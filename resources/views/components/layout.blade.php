@props(['title' => null, 'wide' => false])

<!DOCTYPE html>
<html lang="de">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ $title ? $title.' · ' : '' }}Bewertung Praktika</title>
    @vite(['resources/css/app.css'])
</head>
{{-- "wide" für breite Tabellen wie die Matrix --}}
<body @class(['mx-auto my-12 px-4 font-sans text-gray-800', 'max-w-4xl' => ! $wide, 'max-w-7xl' => $wide])>
    {{ $slot }}
</body>
</html>
