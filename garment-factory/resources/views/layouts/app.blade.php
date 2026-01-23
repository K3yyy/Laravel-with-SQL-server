
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>@yield('title', 'GMS System')</title>

<link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">

@yield('head-styles')

<style>
    body {
        font-family: 'Inter', sans-serif;
        background: #f8fafc;
        min-height: 100vh;
        margin: 0;

    }
    .card {
        border: none;
        border-radius: 10px;
        box-shadow: 0 4px 30px rgba(0,0,0,0.08);
        overflow: hidden;
    }
    .card-header {
        background: linear-gradient(135deg, #1e3a8a, #1e40af);
        color: white;
    }
    th {
        position: sticky;
        top: 0;
        background: #e2e8f0;
        z-index: 10;
    }
    .progress-badge {
        padding: 0.5em 0.9em;
        border-radius: 50px;
        min-width: 74px;
        font-weight: 600;
        font-size: 0.9rem;
        color: white;
    }
    .bg-complete  { background: linear-gradient(90deg, #059669, #10b981); }
    .bg-warning   { background: linear-gradient(90deg, #d97706, #f59e0b); }
    .bg-progress  { background: linear-gradient(90deg, #2563eb, #3b82f6); }
    .badge-over   { background: #dc2626; font-size: 0.8rem; }
</style>
</head>
<body>

<div class="container-fluid py-2">
    @yield('content')
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>

@yield('scripts')
</body>
</html>
