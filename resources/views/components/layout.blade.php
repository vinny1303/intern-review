@props(['title' => null])

<!DOCTYPE html>
<html lang="de">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ $title ? $title.' · ' : '' }}Bewertung Praktika</title>
    @vite(['resources/css/app.css'])
</head>
<body class="mx-auto my-12 max-w-4xl px-4 font-sans text-gray-800">
    {{ $slot }}
</body>
</html>
