<?php

return [
    'required' => 'El campo :attribute es obligatorio.',
    'required_without' => 'El campo :attribute es obligatorio.',
    'string' => 'El campo :attribute debe ser texto.',
    'email' => 'El campo :attribute debe ser un email válido.',
    'unique' => 'El :attribute ya está registrado.',
    'confirmed' => 'La confirmación de :attribute no coincide.',
    'date' => 'El campo :attribute no es una fecha válida.',
    'date_format' => 'El campo :attribute debe tener el formato :format.',
    'before_or_equal' => 'El campo :attribute debe ser una fecha anterior o igual a :date.',
    'after' => 'El campo :attribute debe ser una fecha posterior a :date.',
    'enum' => 'El valor de :attribute no es válido.',
    'in' => 'El valor de :attribute no es válido.',
    'integer' => 'El campo :attribute debe ser un número entero.',
    'file' => 'El campo :attribute debe ser un archivo.',
    'uploaded' => 'No se pudo subir :attribute. Puede superar el límite del servidor.',
    'max' => [
        'string' => 'El campo :attribute no puede superar :max caracteres.',
        'file' => 'El archivo no puede superar :max kilobytes.',
        'numeric' => 'El campo :attribute no puede ser mayor que :max.',
    ],
    'min' => [
        'string' => 'El campo :attribute debe tener al menos :min caracteres.',
        'numeric' => 'El campo :attribute debe ser al menos :min.',
    ],
    'size' => ['string' => 'El campo :attribute debe tener :size caracteres.'],
    'password' => [
        'letters' => 'La contraseña debe incluir al menos una letra.',
        'mixed' => 'La contraseña debe incluir mayúsculas y minúsculas.',
        'numbers' => 'La contraseña debe incluir al menos un número.',
    ],
    'attributes' => [
        'name' => 'nombre', 'title' => 'título', 'password' => 'contraseña', 'birth_date' => 'fecha de nacimiento',
        'gender' => 'género', 'role' => 'rol', 'file' => 'archivo', 'captured_at' => 'fecha de captura',
        'description' => 'descripción',
    ],
];
