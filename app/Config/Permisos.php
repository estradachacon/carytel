<?php

namespace Config;

use CodeIgniter\Config\BaseConfig;

class Permisos extends BaseConfig
{
    public array $modulos = [

        'Finanzas' => [
            'ver_transacciones',
            'ver_cuentas',
            'crear_cuenta',
            'registrar_gasto',
            'registrar_transferencia',
            'ver_cuentas_bancarias',
            'crear_cuenta_bancaria',
            'eliminar_cuenta_bancaria',
            'ver_tarjetas',
            'crear_tarjeta',
            'eliminar_tarjeta',
            'ver_movimientos_bancarios',
            'registrar_movimiento_bancario',
            'eliminar_movimiento_bancario',
        ],

        'Recibos' => [
            'ver_recibos',
            'crear_recibo',
            'editar_recibo',
            'anular_recibo',
        ],

        'Reporte de Excel' => [
            'ver_reporte_excel',
        ],

        'Clientes favoritos' => [
            'ver_clientes_favoritos',
            'crear_clientes_favoritos',
            'editar_clientes_favoritos',
            'eliminar_clientes_favoritos',
        ],

        'clientes' => [
            'ver_clientes',
            'crear_clientes',
            'editar_clientes',
            'eliminar_clientes',
        ],

        'BackUps Automaticos' => [
            'ver_backups',
        ],

        'Ajustes del sistema' => [
            'ver_configuracion',
            'ver_almacenamiento',
            'asignar_permisos',
        ],

        'Gestión de usuarios' => [
            'ver_usuarios',
            'crear_usuarios',
            'editar_usuarios',
            'eliminar_usuarios',
            'ver_roles',
            'editar_roles',
            'eliminar_roles',
            'crear_roles',
        ],
    ];
}