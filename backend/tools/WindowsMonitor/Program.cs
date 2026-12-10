using System.Diagnostics;
using System.Net;
using System.Net.Http.Headers;
using System.Runtime.InteropServices;
using System.Security.Cryptography;
using System.Text;
using System.Text.Json;
using System.Net.Http.Json;
using System.Text.Json.Serialization;
using System.Windows.Forms;
using Microsoft.Win32;

namespace SecureBusinessMonitor;

internal static class Program
{
    private const string RunKey = @"Software\Microsoft\Windows\CurrentVersion\Run";
    private const string ProductRoot = "SecureBusiness\\Monitor";
    private static readonly JsonSerializerOptions JsonOptions = new(JsonSerializerDefaults.Web)
    {
        PropertyNameCaseInsensitive = true,
    };

    [STAThread]
    private static async Task Main(string[] args)
    {
        if (args.Length > 0 && args[0] == "--run")
        {
            await RunAgentAsync();
            return;
        }

        try
        {
            var configPath = Path.Combine(AppContext.BaseDirectory, "securebusiness-monitor.json");
            if (!File.Exists(configPath))
            {
                MessageBox.Show("No encuentro la configuración del paquete. Descarga el instalador desde SecureBusiness y extrae el ZIP completo.",
                    "SecureBusiness Monitor", MessageBoxButtons.OK, MessageBoxIcon.Warning);
                return;
            }

            var package = JsonSerializer.Deserialize<PackageConfig>(File.ReadAllText(configPath), JsonOptions);
            if (package is null || package.AssetId <= 0)
                throw new InvalidDataException("El paquete no contiene un activo válido.");

            if (string.Equals(package.Action, "uninstall", StringComparison.OrdinalIgnoreCase))
            {
                Uninstall(package.AssetId);
                return;
            }

            await InstallAsync(package, configPath);
        }
        catch (Exception ex)
        {
            MessageBox.Show($"No se pudo completar la operación.\n\n{ex.Message}", "SecureBusiness Monitor",
                MessageBoxButtons.OK, MessageBoxIcon.Error);
        }
    }

    private static async Task InstallAsync(PackageConfig package, string packageConfigPath)
    {
        if (string.IsNullOrWhiteSpace(package.ApiBase) || string.IsNullOrWhiteSpace(package.InstallerToken))
            throw new InvalidDataException("El paquete ya fue usado o no contiene una credencial de instalación. Prepara uno nuevo desde SecureBusiness.");

        var api = new Uri(package.ApiBase, UriKind.Absolute);
        if (api.Scheme != Uri.UriSchemeHttps && !IsLoopback(api.Host))
            throw new InvalidOperationException("La conexión de instalación requiere HTTPS fuera de localhost.");

        var answer = MessageBox.Show(
            $"¿Apruebas instalar SecureBusiness Monitor para este equipo?\n\nActivo: {package.AssetName}\nServidor: {api.Host}\n\nEl agente informará CPU, memoria, disco y conexión. Se iniciará ahora y al iniciar sesión en Windows. No ejecuta comandos remotos.",
            "Aprobar instalación de SecureBusiness Monitor", MessageBoxButtons.YesNo, MessageBoxIcon.Information);
        if (answer != DialogResult.Yes) return;

        var claim = await ClaimInstallerAsync(package.ApiBase, package.InstallerToken);
        var installRoot = GetInstallRoot(package.AssetId);
        Directory.CreateDirectory(installRoot);
        var installedExe = Path.Combine(installRoot, "SecureBusinessMonitor.exe");
        var sourceExe = Environment.ProcessPath ?? throw new InvalidOperationException("No pude localizar el ejecutable del instalador.");

        StopInstalledAgent(installedExe);
        CopyPublishedRuntimeFiles(Path.GetDirectoryName(sourceExe)!, installRoot);

        var protectedToken = Dpapi.Protect(Encoding.UTF8.GetBytes(claim.Token));
        var installedConfig = new AgentConfig
        {
            ApiBase = package.ApiBase,
            AssetId = package.AssetId,
            AssetName = package.AssetName,
            ProtectedToken = Convert.ToBase64String(protectedToken),
        };
        File.WriteAllText(Path.Combine(installRoot, "config.json"), JsonSerializer.Serialize(installedConfig, JsonOptions));

        using (var run = Registry.CurrentUser.CreateSubKey(RunKey, writable: true))
        {
            run.SetValue(RunValueName(package.AssetId), $"\"{installedExe}\" --run", RegistryValueKind.String);
        }

        Process.Start(new ProcessStartInfo(installedExe, "--run")
        {
            UseShellExecute = false,
            CreateNoWindow = true,
            WorkingDirectory = installRoot,
        });

        var consumedPackage = new PackageConfig
        {
            Action = "uninstall",
            AssetId = package.AssetId,
            AssetName = package.AssetName,
            ApiBase = package.ApiBase,
        };
        File.WriteAllText(packageConfigPath, JsonSerializer.Serialize(consumedPackage, JsonOptions));
        MessageBox.Show("Instalación aprobada y agente iniciado. Se iniciará automáticamente cada vez que entres a Windows.",
            "SecureBusiness Monitor", MessageBoxButtons.OK, MessageBoxIcon.Information);
    }

    private static async Task<ClaimResponse> ClaimInstallerAsync(string apiBase, string installerToken)
    {
        using var http = new HttpClient { Timeout = TimeSpan.FromSeconds(20) };
        var url = apiBase.TrimEnd('/') + "/monitoring/claim";
        var body = JsonSerializer.Serialize(new { installer_token = installerToken }, JsonOptions);
        using var response = await http.PostAsync(url, new StringContent(body, Encoding.UTF8, "application/json"));
        if (response.StatusCode == HttpStatusCode.Unauthorized)
            throw new InvalidOperationException("El paquete venció o ya fue utilizado. Prepara un instalador nuevo desde SecureBusiness.");
        response.EnsureSuccessStatusCode();
        return (await response.Content.ReadFromJsonAsync<ClaimResponse>(JsonOptions))
            ?? throw new InvalidDataException("El servidor no devolvió el token del agente.");
    }

    private static async Task RunAgentAsync()
    {
        var configPath = Path.Combine(AppContext.BaseDirectory, "config.json");
        if (!File.Exists(configPath)) return;

        var config = JsonSerializer.Deserialize<AgentConfig>(File.ReadAllText(configPath), JsonOptions);
        if (config is null || string.IsNullOrWhiteSpace(config.ApiBase) || string.IsNullOrWhiteSpace(config.ProtectedToken)) return;

        string token;
        try { token = Encoding.UTF8.GetString(Dpapi.Unprotect(Convert.FromBase64String(config.ProtectedToken))); }
        catch (Exception ex) { AppendLog(AppContext.BaseDirectory, "No se pudo desbloquear el token: " + ex.Message); return; }

        using var http = new HttpClient { Timeout = TimeSpan.FromSeconds(15) };
        var apiBase = config.ApiBase.TrimEnd('/');
        while (true)
        {
            try
            {
                var metrics = await ReadMetricsAsync();
                using var request = new HttpRequestMessage(HttpMethod.Post, apiBase + "/monitoring/heartbeat");
                request.Headers.Authorization = new AuthenticationHeaderValue("Bearer", token);
                request.Content = JsonContent.Create(metrics, options: JsonOptions);
                using var response = await http.SendAsync(request);
                if (response.StatusCode == HttpStatusCode.Unauthorized)
                {
                    AppendLog(AppContext.BaseDirectory, "Token revocado; monitor detenido.");
                    return;
                }
                response.EnsureSuccessStatusCode();
                AppendLog(AppContext.BaseDirectory, $"Señales enviadas: CPU {metrics.CpuPercent}%, RAM {metrics.MemoryPercent}%, disco {metrics.DiskPercent}%.");
            }
            catch (Exception ex)
            {
                AppendLog(AppContext.BaseDirectory, "Error de reporte: " + ex.Message);
            }

            await Task.Delay(TimeSpan.FromSeconds(30));
        }
    }

    private static async Task<Heartbeat> ReadMetricsAsync()
    {
        var cpuTask = Task.Run(ReadCpuPercent);
        var memory = ReadMemory();
        var disk = ReadSystemDisk();
        var cpu = await cpuTask;
        return new Heartbeat
        {
            Hostname = Environment.MachineName,
            Os = System.Runtime.InteropServices.RuntimeInformation.OSDescription,
            CpuPercent = cpu,
            MemoryPercent = memory,
            DiskPercent = disk,
            UptimeSeconds = (long)(Environment.TickCount64 / 1000),
            AgentVersion = "1.0.0",
        };
    }

    private static double ReadCpuPercent()
    {
        if (!Native.GetSystemTimes(out var idle1, out var kernel1, out var user1)) return 0;
        Thread.Sleep(1000);
        if (!Native.GetSystemTimes(out var idle2, out var kernel2, out var user2)) return 0;
        var idle = Native.ToUInt64(idle2) - Native.ToUInt64(idle1);
        var total = (Native.ToUInt64(kernel2) - Native.ToUInt64(kernel1)) + (Native.ToUInt64(user2) - Native.ToUInt64(user1));
        return total == 0 ? 0 : Math.Round(Math.Clamp((double)(total - idle) / total * 100, 0, 100), 1);
    }

    private static double ReadMemory()
    {
        var status = new Native.MemoryStatus { Length = (uint)Marshal.SizeOf<Native.MemoryStatus>() };
        if (!Native.GlobalMemoryStatusEx(ref status) || status.TotalPhysical == 0) return 0;
        return Math.Round(Math.Clamp((double)(status.TotalPhysical - status.AvailablePhysical) / status.TotalPhysical * 100, 0, 100), 1);
    }

    private static double ReadSystemDisk()
    {
        var drive = new DriveInfo(Path.GetPathRoot(Environment.SystemDirectory)!);
        return drive.TotalSize <= 0 ? 0 : Math.Round(Math.Clamp((double)(drive.TotalSize - drive.AvailableFreeSpace) / drive.TotalSize * 100, 0, 100), 1);
    }

    private static void Uninstall(int assetId)
    {
        var answer = MessageBox.Show($"¿Desinstalar SecureBusiness Monitor del activo #{assetId}? Se quitará el inicio automático y se borrarán los datos locales.",
            "Aprobar desinstalación", MessageBoxButtons.YesNo, MessageBoxIcon.Warning);
        if (answer != DialogResult.Yes) return;

        using (var run = Registry.CurrentUser.OpenSubKey(RunKey, writable: true))
            run?.DeleteValue(RunValueName(assetId), throwOnMissingValue: false);

        var installRoot = GetInstallRoot(assetId);
        var installedExe = Path.Combine(installRoot, "SecureBusinessMonitor.exe");
        StopInstalledAgent(installedExe);
        if (Directory.Exists(installRoot)) Directory.Delete(installRoot, recursive: true);
        MessageBox.Show("Agente eliminado de este usuario. La revocación del servidor se realiza desde SecureBusiness → Activos → Desactivar.",
            "SecureBusiness Monitor", MessageBoxButtons.OK, MessageBoxIcon.Information);
    }

    private static void StopInstalledAgent(string installedExe)
    {
        foreach (var process in Process.GetProcessesByName("SecureBusinessMonitor"))
        {
            try
            {
                if (string.Equals(process.MainModule?.FileName, installedExe, StringComparison.OrdinalIgnoreCase))
                {
                    process.Kill(entireProcessTree: true);
                    process.WaitForExit(5000);
                }
            }
            catch { }
        }
    }

    private static void CopyPublishedRuntimeFiles(string sourceDirectory, string destinationDirectory)
    {
        foreach (var file in Directory.GetFiles(sourceDirectory, "SecureBusinessMonitor*"))
        {
            var extension = Path.GetExtension(file);
            if (extension.Equals(".exe", StringComparison.OrdinalIgnoreCase)
                || extension.Equals(".dll", StringComparison.OrdinalIgnoreCase)
                || file.EndsWith(".deps.json", StringComparison.OrdinalIgnoreCase)
                || file.EndsWith(".runtimeconfig.json", StringComparison.OrdinalIgnoreCase))
            {
                File.Copy(file, Path.Combine(destinationDirectory, Path.GetFileName(file)), true);
            }
        }
    }

    private static string GetInstallRoot(int id) => Path.Combine(Environment.GetFolderPath(Environment.SpecialFolder.LocalApplicationData), ProductRoot, id.ToString());
    private static string RunValueName(int id) => "SecureBusinessMonitor-" + id;
    private static bool IsLoopback(string host) => host.Equals("localhost", StringComparison.OrdinalIgnoreCase) || IPAddress.TryParse(host, out var ip) && IPAddress.IsLoopback(ip);

    private static void AppendLog(string directory, string message)
    {
        try { File.AppendAllText(Path.Combine(directory, "agent.log"), $"[{DateTime.Now:yyyy-MM-dd HH:mm:ss}] {message}{Environment.NewLine}"); }
        catch { }
    }

    private sealed class PackageConfig
    {
        public string? Action { get; set; }
        public string ApiBase { get; set; } = "";
        public string? InstallerToken { get; set; }
        public int AssetId { get; set; }
        public string AssetName { get; set; } = "";
    }

    private sealed class AgentConfig
    {
        public string ApiBase { get; set; } = "";
        public int AssetId { get; set; }
        public string AssetName { get; set; } = "";
        public string ProtectedToken { get; set; } = "";
    }

    private sealed class ClaimResponse
    {
        public string Token { get; set; } = "";
    }

    private sealed class Heartbeat
    {
        [JsonPropertyName("hostname")] public string Hostname { get; set; } = "";
        [JsonPropertyName("os")] public string Os { get; set; } = "";
        [JsonPropertyName("cpu_percent")] public double CpuPercent { get; set; }
        [JsonPropertyName("memory_percent")] public double MemoryPercent { get; set; }
        [JsonPropertyName("disk_percent")] public double DiskPercent { get; set; }
        [JsonPropertyName("uptime_seconds")] public long UptimeSeconds { get; set; }
        [JsonPropertyName("agent_version")] public string AgentVersion { get; set; } = "";
    }

    private static class Dpapi
    {
        public static byte[] Protect(byte[] bytes) => Transform(bytes, protect: true);
        public static byte[] Unprotect(byte[] bytes) => Transform(bytes, protect: false);

        private static byte[] Transform(byte[] bytes, bool protect)
        {
            var inputPtr = Marshal.AllocHGlobal(bytes.Length);
            Marshal.Copy(bytes, 0, inputPtr, bytes.Length);
            var input = new Native.DataBlob { Size = bytes.Length, Data = inputPtr };
            Native.DataBlob output;
            try
            {
                var ok = protect
                    ? Native.CryptProtectData(ref input, "SecureBusiness Monitor", IntPtr.Zero, IntPtr.Zero, IntPtr.Zero, 0, out output)
                    : Native.CryptUnprotectData(ref input, IntPtr.Zero, IntPtr.Zero, IntPtr.Zero, IntPtr.Zero, 0, out output);
                if (!ok) throw new System.ComponentModel.Win32Exception(Marshal.GetLastWin32Error());
                var result = new byte[output.Size];
                Marshal.Copy(output.Data, result, 0, result.Length);
                Native.LocalFree(output.Data);
                return result;
            }
            finally { Marshal.FreeHGlobal(inputPtr); }
        }
    }

    private static class Native
    {
        [StructLayout(LayoutKind.Sequential)] public struct DataBlob { public int Size; public IntPtr Data; }
        [StructLayout(LayoutKind.Sequential)] public struct FileTime { public uint Low; public uint High; }
        [StructLayout(LayoutKind.Sequential, CharSet = CharSet.Auto)] public struct MemoryStatus
        {
            public uint Length; public uint MemoryLoad; public ulong TotalPhysical; public ulong AvailablePhysical;
            public ulong TotalPageFile; public ulong AvailablePageFile; public ulong TotalVirtual; public ulong AvailableVirtual; public ulong AvailableExtendedVirtual;
        }

        [DllImport("kernel32.dll", SetLastError = true)] public static extern bool GetSystemTimes(out FileTime idle, out FileTime kernel, out FileTime user);
        [DllImport("kernel32.dll", SetLastError = true)] public static extern bool GlobalMemoryStatusEx(ref MemoryStatus buffer);
        [DllImport("crypt32.dll", SetLastError = true, CharSet = CharSet.Unicode)] public static extern bool CryptProtectData(ref DataBlob input, string description, IntPtr entropy, IntPtr reserved, IntPtr prompt, uint flags, out DataBlob output);
        [DllImport("crypt32.dll", SetLastError = true)] public static extern bool CryptUnprotectData(ref DataBlob input, IntPtr description, IntPtr entropy, IntPtr reserved, IntPtr prompt, uint flags, out DataBlob output);
        [DllImport("kernel32.dll")] public static extern IntPtr LocalFree(IntPtr memory);
        public static ulong ToUInt64(FileTime fileTime) => ((ulong)fileTime.High << 32) | fileTime.Low;
    }
}
