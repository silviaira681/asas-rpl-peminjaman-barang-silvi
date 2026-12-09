<?php
declare(strict_types=1);

function gambarBarang(string $kodeBarang): ?string
{
    $namaDasar = preg_replace('/[^A-Za-z0-9_-]/', '_', $kodeBarang);

    if ($namaDasar === '') {
        return null;
    }

    foreach (['jpg', 'jpeg', 'png', 'webp'] as $ekstensi) {
        $namaFile = $namaDasar . '.' . $ekstensi;
        $pathFile = dirname(__DIR__) . '/uploads/barang/' . $namaFile;

        if (is_file($pathFile)) {
            return 'uploads/barang/' . $namaFile;
        }
    }

    return null;
}

function ilustrasiBarang(string $namaBarang, string $kategori): string
{
    $teksPencarian = strtolower($namaBarang . ' ' . $kategori);

    if (strpos($teksPencarian, 'laptop') !== false || strpos($teksPencarian, 'notebook') !== false) {
        $bentuk = '<rect x="91" y="48" width="138" height="97" rx="8" fill="#1e3a8a"/><rect x="100" y="57" width="120" height="78" rx="3" fill="#bfdbfe"/><path d="M67 154h186l-17 18H84z" fill="#334155"/>';
    } elseif (strpos($teksPencarian, 'keyboard') !== false) {
        $bentuk = '<rect x="66" y="78" width="188" height="85" rx="12" fill="#334155"/><rect x="79" y="91" width="162" height="58" rx="5" fill="#e2e8f0"/><path d="M91 104h138M91 117h138M91 130h105" stroke="#64748b" stroke-width="5" stroke-dasharray="8 5"/>';
    } elseif (strpos($teksPencarian, 'mouse') !== false) {
        $bentuk = '<path d="M160 49c-35 0-58 26-58 62v35c0 25 23 43 58 43s58-18 58-43v-35c0-36-23-62-58-62z" fill="#334155"/><path d="M160 51v52m-57 0h114" stroke="#bfdbfe" stroke-width="5"/><rect x="153" y="63" width="14" height="24" rx="7" fill="#60a5fa"/>';
    } elseif (strpos($teksPencarian, 'kursi') !== false || strpos($teksPencarian, 'chair') !== false) {
        $bentuk = '<rect x="111" y="45" width="98" height="83" rx="12" fill="#2563eb"/><rect x="96" y="123" width="128" height="24" rx="8" fill="#1e3a8a"/><path d="M125 147v30m70-30v30m-35-30v30m-45 0h90" stroke="#334155" stroke-width="9" stroke-linecap="round"/>';
    } elseif (strpos($teksPencarian, 'layar') !== false || strpos($teksPencarian, 'screen') !== false) {
        $bentuk = '<rect x="70" y="45" width="180" height="112" rx="7" fill="#334155"/><rect x="80" y="55" width="160" height="92" fill="#fff"/><path d="M160 157v31m-37 0h74" stroke="#64748b" stroke-width="7" stroke-linecap="round"/>';
    } elseif (strpos($teksPencarian, 'proyektor') !== false || strpos($teksPencarian, 'projector') !== false) {
        $bentuk = '<rect x="74" y="81" width="172" height="77" rx="18" fill="#475569"/><circle cx="222" cy="119" r="25" fill="#1e3a8a"/><circle cx="222" cy="119" r="15" fill="#bfdbfe"/><path d="M93 99h48m-48 15h34m-34 15h42" stroke="#cbd5e1" stroke-width="5" stroke-linecap="round"/><rect x="111" y="158" width="98" height="12" rx="6" fill="#334155"/>';
    } elseif (strpos($teksPencarian, 'multimeter') !== false) {
        $bentuk = '<rect x="105" y="42" width="110" height="135" rx="18" fill="#dc2626"/><rect x="121" y="58" width="78" height="39" rx="5" fill="#dbeafe"/><path d="M132 81l14-10 12 8 15-12" fill="none" stroke="#1e3a8a" stroke-width="4"/><circle cx="160" cy="124" r="19" fill="#f8fafc" stroke="#334155" stroke-width="5"/><path d="M160 124l10-10" stroke="#334155" stroke-width="4"/><path d="M130 176v14m60-14v14" stroke="#334155" stroke-width="5"/>';
    } elseif (strpos($teksPencarian, 'crimping') !== false || strpos($teksPencarian, 'tang') !== false) {
        $bentuk = '<path d="M111 51l37 55-16 13-49-43c-17-15-23-33-15-43 9-11 27-4 43 18zm98 0l-37 55 16 13 49-43c17-15 23-33 15-43-9-11-27-4-43 18z" fill="#64748b"/><path d="M148 106l-43 77m67-77 43 77" stroke="#2563eb" stroke-width="17" stroke-linecap="round"/>';
    } elseif (strpos($teksPencarian, 'router') !== false) {
        $bentuk = '<path d="M105 102V58m110 44V58" stroke="#334155" stroke-width="8" stroke-linecap="round"/><rect x="72" y="101" width="176" height="59" rx="14" fill="#1e3a8a"/><circle cx="107" cy="132" r="6" fill="#86efac"/><circle cx="129" cy="132" r="6" fill="#86efac"/><path d="M171 125h54" stroke="#bfdbfe" stroke-width="7" stroke-linecap="round"/>';
    } elseif (strpos($teksPencarian, 'switch') !== false) {
        $bentuk = '<rect x="63" y="82" width="194" height="77" rx="12" fill="#334155"/><path d="M84 105h152" stroke="#cbd5e1" stroke-width="5"/><g fill="#60a5fa"><rect x="84" y="119" width="20" height="20" rx="3"/><rect x="112" y="119" width="20" height="20" rx="3"/><rect x="140" y="119" width="20" height="20" rx="3"/><rect x="168" y="119" width="20" height="20" rx="3"/><rect x="196" y="119" width="20" height="20" rx="3"/><rect x="224" y="119" width="20" height="20" rx="3"/></g>';
    } elseif (preg_match('/\bpc\b|komputer/', $teksPencarian) === 1) {
        $bentuk = '<rect x="61" y="57" width="130" height="95" rx="8" fill="#1e3a8a"/><rect x="71" y="67" width="110" height="75" fill="#bfdbfe"/><path d="M126 152v18m-30 0h60" stroke="#334155" stroke-width="8" stroke-linecap="round"/><rect x="204" y="76" width="48" height="96" rx="7" fill="#475569"/><circle cx="228" cy="151" r="5" fill="#86efac"/>';
    } elseif (strpos($teksPencarian, 'jaringan') !== false || strpos($teksPencarian, 'network') !== false) {
        $bentuk = '<rect x="72" y="83" width="176" height="75" rx="13" fill="#334155"/><path d="M92 106h136" stroke="#cbd5e1" stroke-width="5"/><g fill="#60a5fa"><circle cx="105" cy="133" r="8"/><circle cx="135" cy="133" r="8"/><circle cx="165" cy="133" r="8"/><circle cx="195" cy="133" r="8"/><circle cx="225" cy="133" r="8"/></g>';
    } else {
        $bentuk = '<path d="M160 48l83 43v86l-83 43-83-43V91z" fill="#2563eb"/><path d="M77 91l83 45 83-45M160 136v84" fill="none" stroke="#bfdbfe" stroke-width="8" stroke-linejoin="round"/>';
    }

    $svg = '<svg xmlns="http://www.w3.org/2000/svg" width="320" height="240" viewBox="0 0 320 240">'
        . '<rect width="320" height="240" rx="18" fill="#eff6ff"/>'
        . '<circle cx="160" cy="112" r="82" fill="#dbeafe"/>'
        . $bentuk
        . '</svg>';

    return 'data:image/svg+xml;base64,' . base64_encode($svg);
}

function ilustrasiKategori(string $namaKategori): string
{
    $kategori = strtolower($namaKategori);

    if (strpos($kategori, 'elektron') !== false) {
        return ilustrasiBarang('Multimeter Digital', $namaKategori);
    }

    if (strpos($kategori, 'presentasi') !== false) {
        return ilustrasiBarang('LCD Proyektor', $namaKategori);
    }

    if (strpos($kategori, 'jaringan') !== false) {
        return ilustrasiBarang('Router', $namaKategori);
    }

    if (strpos($kategori, 'komputer') !== false) {
        return ilustrasiBarang('Laptop Praktik', $namaKategori);
    }

    return ilustrasiBarang($namaKategori, $namaKategori);
}
