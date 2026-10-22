@props(['title' => null])

<!DOCTYPE html>
<html lang="de">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ $title ? $title.' · ' : '' }}Bewertung Praktika</title>
    <style>
        body { font-family: system-ui, sans-serif; max-width: 56rem; margin: 3rem auto; padding: 0 1rem; color: #1f2937; }
        header { display: flex; justify-content: space-between; align-items: center; }
        label { display: block; margin-top: 1rem; font-weight: 600; }
        input, select, textarea { width: 100%; padding: .5rem; margin-top: .25rem; box-sizing: border-box; font: inherit; }
        button { margin-top: 1.5rem; padding: .5rem 1rem; cursor: pointer; }
        header button { margin-top: 0; }
        .error { color: #b91c1c; margin: .25rem 0 0; }
        .status { color: #166534; background: #f0fdf4; padding: .5rem .75rem; }
        table { width: 100%; border-collapse: collapse; }
        th, td { text-align: left; padding: .4rem .5rem; border-bottom: 1px solid #e5e7eb; }
    </style>
</head>
<body>
    {{ $slot }}
</body>
</html>
