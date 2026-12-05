{{-- Đợt 8: trang Schedule chế độ Day không có khung app, nạp trong iframe của ngăn lịch ngày (planner/partials/day-panel).
     Dùng lại planner/partials/grid (ẩn chuyển view, Planned/Available, Unscheduled qua $embed). Không có panel chi tiết: mở việc
     (panel = id) thì mở ở trang ngoài nếu trang đó có việc trong store, không thì sang My tasks. --}}
<!DOCTYPE html>
<html lang="en" data-theme="dark" class="h-full">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover, interactive-widget=resizes-content">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>Schedule · {{ config('app.name', 'Kairo') }}</title>
    <link rel="icon" type="image/svg+xml" href="{{ asset('favicon.svg') }}">
    @include('shared.theme')
    @vite(['resources/css/app.css', 'resources/js/kairo.js'])
</head>
<body class="h-full overflow-hidden bg-panel text-fg" x-data="{ panel: null, drawer: false }"
      x-init="$watch('panel', (id) => {
          if (!id) return;
          panel = null;
          const P = window.parent;
          const go = () => ((P || window).location.href = '{{ url('/my-tasks') }}?task=' + id);
          try {
              if (P === window || !P.Alpine?.store('tasks')) return go();
              const open = () => (P.Alpine.$data(P.document.body).panel = id);
              if (P.Alpine.store('tasks').get?.(id)) return open();
              // Đợt 26: trang ngoài chưa có việc này (Inbox, Projects…): tải về store của nó rồi mở panel tại chỗ
              if (!P.taskSync?.adopt) return go();
              fetch('{{ url('/tasks') }}/' + id, { headers: { Accept: 'application/json' } })
                  .then((r) => (r.ok ? r.json() : Promise.reject())).then((j) => { P.taskSync.adopt(j); open() }).catch(go);
          } catch { go() }
      })">
<script>
    window.taskState = @js($state);
    // Việc tạo hoặc đổi trong ngăn (bấm ô giờ trống) cũng vào store của trang ngoài để danh sách ở đó hiện ngay
    document.addEventListener('alpine:initialized', () => {
        const own = window.taskSync?.adopt;
        if (own && window.parent !== window) window.taskSync.adopt = (j) => { own(j); try { window.parent.taskSync?.adopt(j) } catch {} };
    });
</script>
@include('planner.partials.grid', ['cfg' => $cfg, 'waiting' => $waiting, 'calendars' => $calendars, 'embed' => true])
<x-toast />
</body>
</html>
