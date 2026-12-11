
@props(['dashboard' => null])

@auth

    @php
        // Chỉ sử dụng dữ liệu đã được HomeController cung cấp.
        $daily = is_array($dashboard)
            ? ($dashboard['daily'] ?? null)
            : null;

        $overview = is_array($dashboard)
            ? ($dashboard['overview'] ?? null)
            : null;
    @endphp

    <section id="study-progress"
             class="fc-study"
             aria-labelledby="fc-study-title">

        <h2 id="fc-study-title"
            class="visually-hidden">
            Tiến độ học tập
        </h2>

        <div class="fc-study-panel">

            <x-daily-tasks :daily="$daily" />

            <x-study-overview :overview="$overview" />

        </div>

    </section>

@endauth
