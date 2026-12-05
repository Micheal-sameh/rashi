{{-- Desktop table wrapper (hidden below md). Slots: $head (<th> cells) and the default slot (<tr> rows). --}}
<div class="d-none d-md-block">
    <div class="table-responsive rounded-4 shadow-soft">
        <table class="table table-hover align-middle mb-0">
            <thead>
                <tr>
                    {{ $head }}
                </tr>
            </thead>
            <tbody>
                {{ $slot }}
            </tbody>
        </table>
    </div>
</div>
