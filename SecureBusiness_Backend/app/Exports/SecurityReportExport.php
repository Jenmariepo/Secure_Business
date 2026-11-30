<?php
namespace App\Exports;
use App\Models\{Incident,Asset,Vulnerability,RiskAssessment,Alert};
use Maatwebsite\Excel\Concerns\{FromArray,WithHeadings,ShouldAutoSize};
class SecurityReportExport implements FromArray,WithHeadings,ShouldAutoSize {
 public function __construct(private int $organizationId,private string $from,private string $to){}
 public function headings():array{return ['Indicador','Valor'];}
 public function array():array{$q=Incident::where('organization_id',$this->organizationId)->whereBetween('created_at',[$this->from.' 00:00:00',$this->to.' 23:59:59']);return [['Incidentes en período',(clone $q)->count()],['Incidentes abiertos',(clone $q)->whereNotIn('status',['resolved','closed'])->count()],['Incidentes críticos',(clone $q)->where('severity','critical')->count()],['Activos',Asset::where('organization_id',$this->organizationId)->count()],['Vulnerabilidades',Vulnerability::where('organization_id',$this->organizationId)->count()],['Vulnerabilidades pendientes',Vulnerability::where('organization_id',$this->organizationId)->whereIn('status',['open','in_progress'])->count()],['Evaluaciones de riesgo',RiskAssessment::where('organization_id',$this->organizationId)->count()],['Alertas sin leer',Alert::where('organization_id',$this->organizationId)->where('is_read',false)->count()]];}
}
