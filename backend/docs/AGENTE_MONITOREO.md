# Monitorización de activos Windows

SecureBusiness puede recibir telemetría básica de un equipo Windows por activo registrado. El agente informa cada 30 segundos; el panel se actualiza cada 15 segundos y marca el equipo sin conexión tras 90 segundos. Se generan alertas al llegar a CPU 90 %, memoria 90 % o disco 95 %.

## Preparación del servidor

Haz doble clic en `Actualizar-Monitorizacion.bat` una vez. Usa el PHP de Herd ubicado en el perfil del usuario; si esa ruta no existe, intenta usar `php` del PATH.

La migración añade los campos para emitir instaladores de un solo uso. Reinicia el servidor Laravel si ya estaba iniciado. Los cuatro archivos publicados en `public/securebusiness/agent-build/` deben estar presentes para que el panel pueda incluirlos en la descarga.

## Instalar desde SecureBusiness

1. Registra el activo en **Activos** e inicia sesión con un usuario con permiso para gestionar activos.
2. En la fila del activo, pulsa **Descargar instalador**. El panel descarga `SecureBusiness-Monitor-ID.zip`.
3. En el equipo que se supervisará, extrae el ZIP y abre `SecureBusinessMonitor.exe`.
4. Revisa el activo y servidor indicados y aprueba con **Sí** en el cuadro de Windows.
5. El agente se instala para el usuario actual, empieza a reportar y se inicia automáticamente en los próximos inicios de sesión.

No hay que abrir PowerShell para instalarlo. El navegador no puede ejecutar un programa por sí solo; abrir el EXE y aprobar el cuadro local de Windows son pasos necesarios. El paquete de instalación vence en 30 minutos y se consume una vez. Para reinstalar, pulsa **Reinstalar agente** y usa el ZIP nuevo.

El ejecutable y los archivos de aplicación se compilan desde el código fuente con:

```powershell
dotnet publish tools/WindowsMonitor/SecureBusinessMonitor.csproj -c Release -o public/securebusiness/agent-build
```

El panel incluye el EXE y sus archivos de aplicación en el ZIP. Los equipos supervisados necesitan tener instalado **.NET 8 Desktop Runtime**. La sesión de desarrollo ya lo tiene instalado. El runtime autónomo de Windows no se pudo incluir porque NuGet no está accesible desde el entorno de compilación.

## Desinstalar

En **Activos**, pulsa **Desactivar**. El panel revoca primero el token y descarga un ZIP de desinstalación. Extrae ese ZIP en el equipo y abre `SecureBusinessMonitor.exe`; acepta la confirmación. Se quita el inicio automático y los archivos locales. Si el equipo no está disponible, el token ya quedó revocado y el agente dejará de enviar datos cuando intente reportar.

## Red y alcance

`127.0.0.1` solo funciona si Laravel y el agente están en el mismo equipo. Para otros equipos, configura una dirección alcanzable desde esa red y protegida con HTTPS. No publiques `php artisan serve` directamente en Internet; utiliza un servidor web configurado con TLS.

El agente solo lee nombre del equipo, versión de Windows, uso de CPU, memoria, unidad de sistema y tiempo encendido. No lee archivos ni contraseñas, no inspecciona procesos y el servidor no puede ejecutar comandos remotos. SecureAI no se usa para controlar el equipo. Esta función es monitorización básica, no antivirus ni detección de intrusiones.
