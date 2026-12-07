<?php

namespace Database\Seeders;

use App\Models\ObraSocial;
use Illuminate\Database\Seeder;

class ObrasSocialesSeeder extends Seeder
{
    /**
     * Obras sociales y prepagas de ACLISA, APS y FEMEFOR (dic 2026).
     * Sin ART/Seguros. Incluye suspendidas y rescindidas.
     * Usa firstOrCreate por nombre: se puede correr más de una vez sin duplicar.
     */
    public function run(): void
    {
        $obras = [
            ['A.A.M.M (ASOC. ARG. MUTUAL MOTOCICLISTAS)', 'ACLISA'],
            ['AMP - ASOCIACION MUTUAL POLICIAL', 'ACLISA, APS, FEMEFOR'],
            ['AMUR - ASOC. MUTUAL RURALISTA', 'ACLISA'],
            ['ASOCIACION MUTUAL 23 DE DICIEMBRE', 'ACLISA'],
            ['ASSISTRAVEL', 'ACLISA'],
            ['AVALIAN (EX ACA SALUD)', 'ACLISA, APS, FEMEFOR'],
            ['BRAMED', 'ACLISA, APS, FEMEFOR'],
            ['COBERTURA MEDICA DEPORTIVA', 'ACLISA'],
            ['CONEXION SALUD', 'ACLISA'],
            ['ELEVAR (PASTELEROS)', 'ACLISA, APS'],
            ['FAA - FUTBOLISTAS ARGENTINOS AGREMIADOS', 'ACLISA'],
            ['FEDERACION GREMIAL PERSONAL INDUSTRIA DE LA CARNE Y SUS DERIVADOS', 'ACLISA'],
            ['GALENO', 'ACLISA, APS, FEMEFOR'],
            ['GERDANNA', 'ACLISA'],
            ['GLOBAL EMPRESARIA', 'FEMEFOR'],
            ['IASEP', 'ACLISA, APS, FEMEFOR'],
            ['JERARQUICOS SALUD (AMPJBON)', 'ACLISA, APS, FEMEFOR'],
            ['LADRILLEROS - OSPL', 'ACLISA'],
            ['MEDICUS', 'ACLISA, APS'],
            ['MEDIFE', 'ACLISA, FEMEFOR'],
            ['MELD SALUD - OSMISS', 'ACLISA'],
            ['MOSAISTAS - OSPM - FOR SALUD', 'APS'],
            ['NOBIS', 'ACLISA, FEMEFOR'],
            ['OBRA SOCIAL DEL PERSONAL DE FARMACIAS', 'ACLISA, APS, FEMEFOR'],
            ['OBRA SOCIAL PERSONAL DE IMPRENTAS, DIARIOS Y AFINES', 'FEMEFOR'],
            ['OBRA SOCIAL PERSONAL ENTIDADES DEPORTIVAS Y CIVILES', 'FEMEFOR'],
            ['OMINT', 'ACLISA'],
            ['OSCAC - CONDUC. CAMIONEROS Y PERS. DEL TRANSP AUTOMOTOR DE CARGAS', 'ACLISA, APS, FEMEFOR'],
            ['OSDE', 'APS, FEMEFOR'],
            ['OSDEPYM - EMPRESARIOS, PROFESIONALES Y MONOTRIBUTISTAS', 'ACLISA'],
            ['OSDOP', 'ACLISA, FEMEFOR'],
            ['OSECAC', 'ACLISA, APS'],
            ['OSFATLYF - LUZ Y FUERZA', 'ACLISA, APS, FEMEFOR'],
            ['OSFATUN', 'ACLISA, APS, FEMEFOR'],
            ['OSFFENTOS', 'APS, FEMEFOR'],
            ['OSIAD', 'ACLISA, APS, FEMEFOR'],
            ['OSJERA', 'ACLISA, APS, FEMEFOR'],
            ['OSMATA', 'ACLISA'],
            ['OSPACP AUXILIAR DE CASAS PARTICULARES', 'ACLISA'],
            ['OSPAGA', 'ACLISA, APS'],
            ['OSPATCA - PERSONAL TECNICO ADMINISTRATIVO DE LA CONSTRUCCION', 'ACLISA, APS, FEMEFOR'],
            ['OSPCYD - PERSONAL DE CARGAS Y DESCARGAS', 'ACLISA'],
            ['OSPE', 'ACLISA'],
            ['OSPECON', 'ACLISA, APS, FEMEFOR'],
            ['OSPEDYC', 'ACLISA, APS, FEMEFOR'],
            ['OSPEP (ODONTOLOGIA)', 'ACLISA'],
            ['OSPERYHRA (ODONTOLOGIA)', 'ACLISA'],
            ['OSPES - ESTACIONES DE SERVICIOS', 'ACLISA, APS, FEMEFOR'],
            ['OSPIDA', 'ACLISA'],
            ['OSPIM - INDUSTRIA MOLINERA', 'ACLISA, APS'],
            ['OSPIMA MADEREROS', 'ACLISA'],
            ['OSPIQYP', 'ACLISA, APS'],
            ['OSPLAD - ACTIVIDAD DOCENTE', 'FEMEFOR'],
            ['OSPPRA', 'ACLISA'],
            ['OSPRERA', 'FEMEFOR'],
            ['OSPSA - SANIDAD', 'ACLISA'],
            ['OSPSIP', 'ACLISA'],
            ['OSPTV - PERSONAL DE TELEVISION', 'APS, FEMEFOR'],
            ['OSSEG', 'ACLISA'],
            ['OSTEL', 'ACLISA'],
            ['OSTRAC', 'FEMEFOR'],
            ['OSUTHGRA', 'ACLISA, APS'],
            ['OSUTHGRA - BIOLAB', 'ACLISA'],
            ['PATRONES DE CABOTAJE', 'APS'],
            ['PODER JUDICIAL', 'ACLISA, APS, FEMEFOR'],
            ['POLICIA FEDERAL ARGENTINA (OSPFA)', 'ACLISA, FEMEFOR'],
            ['PREVENCION SALUD', 'ACLISA, APS, FEMEFOR'],
            ['SADAIC', 'ACLISA'],
            ['SALUD INTEGRAL', 'ACLISA'],
            ['SAN PEDRO', 'ACLISA, FEMEFOR'],
            ['SANCOR SALUD', 'ACLISA, APS, FEMEFOR'],
            ['SCIS', 'ACLISA, APS, FEMEFOR'],
            ['SEMBRAR SALUD', 'ACLISA, APS'],
            ['SMAI', 'ACLISA'],
            ['SOMU - PERSONAL MARITIMO', 'ACLISA'],
            ['SPF - REGIMEN DE DISCAPACIDAD C.A.D.O.S', 'ACLISA'],
            ['SPF - SERVICIO PENITENCIARIO FEDERAL', 'ACLISA, APS, FEMEFOR'],
            ['SPM - BANCARIOS', 'ACLISA'],
            ['SWISS MEDICAL', 'ACLISA, APS'],
            ['TV SALUD (TELEVISION)', 'ACLISA'],
            ['UNION PERSONAL', 'ACLISA'],
            ['UTEPLIM', 'APS'],
            ['VISITAR', 'ACLISA, APS, FEMEFOR'],
        ];

        $nuevas = 0;
        foreach ($obras as [$nombre, $prestadora]) {
            $obra = ObraSocial::firstOrCreate(
                ['nombre' => $nombre],
                ['prestadora' => $prestadora, 'activo' => true]
            );
            if ($obra->wasRecentlyCreated) {
                $nuevas++;
            }
        }

        $this->command->info(count($obras) . " en la lista, {$nuevas} nuevas cargadas.");
    }
}
