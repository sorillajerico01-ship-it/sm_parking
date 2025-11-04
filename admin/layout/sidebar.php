<?php
declare(strict_types=1);

$currentPage = basename($_SERVER['PHP_SELF']);
$uname = (string)($user['name'] ?? 'User');
$parts = preg_split('/\s+/', trim($uname));
$initials = strtoupper(substr($parts[0] ?? '',0,1) . substr($parts[1] ?? '',0,1));
?>
<aside class="hidden md:flex md:w-72 md:flex-col bg-white border-r border-gray-200">
    <div class="h-14 flex items-center px-4">
        <div class="flex items-center gap-2">
            <div class="h-8 w-8 rounded-md bg-blue-600 text-white flex items-center justify-center text-sm font-semibold shadow-sm">
                SP
            </div>
            <div class="font-semibold text-gray-900 tracking-tight">SM Parking · Admin</div>
        </div>
    </div>
    <div class="px-4 pb-3">
        <div class="rounded-lg border border-gray-200 bg-white p-4 flex items-center gap-3 shadow-sm">
            <div class="h-10 w-10 rounded-full bg-blue-600 text-white flex items-center justify-center text-sm font-semibold">
                <?php echo htmlspecialchars($initials ?: 'AD', ENT_QUOTES, 'UTF-8'); ?>
            </div>
            <div class="min-w-0">
                <div class="text-sm font-medium text-gray-900 truncate"><?php echo htmlspecialchars($uname, ENT_QUOTES, 'UTF-8'); ?></div>
                <div class="text-xs text-gray-500 truncate"><?php echo htmlspecialchars((string)($user['role'] ?? ''), ENT_QUOTES, 'UTF-8'); ?></div>
            </div>
        </div>
    </div>
    <nav class="flex-1 px-2 py-2 space-y-1 text-sm">
        <div class="px-2 pb-2 text-[11px] font-semibold uppercase tracking-wider text-gray-500">Navigation</div>
        <?php
        $links = [
            ['url' => 'index.php', 'label' => 'Dashboard', 'icon' => 'M3 12h18M3 6h18M3 18h18', 'active' => $currentPage === 'index.php'],
            ['url' => 'floors.php', 'label' => 'Floors', 'icon' => 'M4 6h16v12H4z M8 10h8', 'active' => $currentPage === 'floors.php'],
            ['url' => 'zones.php', 'label' => 'Zones', 'icon' => 'M4 8l8-4 8 4v8l-8 4-8-4z', 'active' => $currentPage === 'zones.php'],
            ['url' => 'slots.php', 'label' => 'Slots', 'icon' => 'M5 7h14M5 12h14M5 17h14', 'active' => $currentPage === 'slots.php'],
            ['url' => 'penalties.php', 'label' => 'Fines & Payments', 'icon' => 'M12 9v2m0 4h.01M4 7h16l-2 10H6L4 7z', 'active' => $currentPage === 'penalties.php'],
            ['url' => 'fines.php', 'label' => 'Fine Types', 'icon' => 'M12 6v12M6 12h12', 'active' => $currentPage === 'fines.php'],
        ];
        $secondary = [
            ['url' => '../logout.php', 'label' => 'Logout', 'icon' => 'M15 12H3m6-6l-6 6 6 6', 'active' => false],
        ];
        foreach ($links as $link):
            $isActive = $link['active'];
            $activeClass = $isActive
                ? 'bg-blue-100 text-blue-800 ring-1 ring-blue-300 border-l-2 border-blue-700'
                : 'text-gray-700 hover:bg-gray-50 hover:border-l-2 hover:border-blue-100';
        ?>
            <a href="<?php echo htmlspecialchars($link['url'], ENT_QUOTES, 'UTF-8'); ?>"
               class="sidebar-link group flex items-center gap-2 rounded px-3 py-2 <?php echo $activeClass; ?>"
               <?php echo $isActive ? 'aria-current="page"' : ''; ?>
               title="<?php echo htmlspecialchars($link['label'], ENT_QUOTES, 'UTF-8'); ?>">
                <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" class="h-4 w-4 opacity-80 group-hover:opacity-100"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="<?php echo $link['icon']; ?>"/></svg>
                <span class="truncate"><?php echo htmlspecialchars($link['label'], ENT_QUOTES, 'UTF-8'); ?></span>
            </a>
        <?php endforeach; ?>
        <div class="px-2 pt-3 mt-3 border-t border-gray-100 text-[11px] font-semibold uppercase tracking-wider text-gray-500">Account</div>
        <?php foreach ($secondary as $link): ?>
            <a href="<?php echo htmlspecialchars($link['url'], ENT_QUOTES, 'UTF-8'); ?>" class="sidebar-link group flex items-center gap-2 rounded px-3 py-2 text-gray-700 hover:bg-gray-50 hover:border-l-2 hover:border-blue-100" title="<?php echo htmlspecialchars($link['label'], ENT_QUOTES, 'UTF-8'); ?>">
                <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" class="h-4 w-4 opacity-80 group-hover:opacity-100"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="<?php echo $link['icon']; ?>"/></svg>
                <span class="truncate"><?php echo htmlspecialchars($link['label'], ENT_QUOTES, 'UTF-8'); ?></span>
            </a>
        <?php endforeach; ?>
    </nav>
    <div class="px-4 py-3 text-xs text-gray-500 border-t border-gray-100">© <?php echo date('Y'); ?> SM Parking</div>
</aside>


