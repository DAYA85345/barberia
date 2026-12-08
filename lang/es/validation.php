<?php

// Mensajes de validación en español (solo las reglas que usa el sistema).
return [
    'required'      => 'El campo :attribute es obligatorio.',
    'string'        => 'El campo :attribute debe ser texto.',
    'email'         => 'Escribe un correo válido en :attribute.',
    'integer'       => 'El campo :attribute debe ser un número entero.',
    'numeric'       => 'El campo :attribute debe ser un número.',
    'boolean'       => 'El campo :attribute no es válido.',
    'in'            => 'El valor de :attribute no es válido.',
    'exists'        => 'El valor de :attribute no existe.',
    'unique'        => 'Ya existe un registro con ese :attribute.',
    'regex'         => 'El formato de :attribute no es válido.',
    'date_format'   => 'El campo :attribute no tiene el formato de fecha correcto.',
    'multiple_of'   => 'El campo :attribute debe ser múltiplo de :value.',
    'decimal'       => 'El campo :attribute debe tener como máximo :decimal decimales.',
    'max' => [
        'numeric' => 'El campo :attribute no puede ser mayor que :max.',
        'string'  => 'El campo :attribute no puede tener más de :max caracteres.',
    ],
    'min' => [
        'numeric' => 'El campo :attribute debe ser al menos :min.',
        'string'  => 'El campo :attribute debe tener al menos :min caracteres.',
    ],
    'between' => [
        'numeric' => 'El campo :attribute debe estar entre :min y :max.',
        'string'  => 'El campo :attribute debe tener entre :min y :max caracteres.',
    ],

    'attributes' => [
        'email'        => 'correo',
        'password'     => 'contraseña',
        'nombre'       => 'nombre',
        'telefono'     => 'teléfono',
        'precio'       => 'precio',
        'duracion_min' => 'duración',
        'servicio_id'  => 'servicio',
        'barbero_id'   => 'barbero',
        'fecha'        => 'fecha',
        'hora'         => 'hora',
        'dia_semana'   => 'día',
        'hora_inicio'  => 'hora de inicio',
        'hora_fin'     => 'hora de fin',
        'codigo'       => 'código',
        'estado'       => 'estado',
    ],
];
