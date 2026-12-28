{{-- Loads public/css/pages/<name>.css right here, so it keeps its place in the cascade. --}}
@props(['name'])
<link rel="stylesheet" href="{{ asset("css/pages/$name.css") }}?v={{ filemtime(public_path("css/pages/$name.css")) }}">
