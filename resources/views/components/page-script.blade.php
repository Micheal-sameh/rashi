{{--
    Loads public/js/pages/<name>.js right here. Values the script needs from PHP (translations, URLs, ids)
    go in :data and are read in the script as pageData.<key>.
--}}
@props(['name', 'data' => []])
@if ($data)
    <script>Object.assign(window.pageData ??= {}, {{ Illuminate\Support\Js::from($data) }});</script>
@endif
<script src="{{ asset("js/pages/$name.js") }}?v={{ filemtime(public_path("js/pages/$name.js")) }}"></script>
