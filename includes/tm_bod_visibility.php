<?php
/** Read-only projections; saved presentation content and dashboard grants are unchanged. */
function tmBodFullView(): bool {
    if (!in_array(reportRoleUser(), ['admin 1','admin 2','test 1'], true)) return false;
    foreach (portalFeatureCatalog() as $key => $feature) {
        if (str_starts_with($key, 'dashboard:') && !in_array($key,['dashboard:department','dashboard:near-ed'],true) && !reportPermission($key)) return false;
    }
    return true;
}
function tmBodVisibleIds(array $template): array {
    if (tmBodFullView()) return array_column($template['slides'] ?? [], 'id');
    $director = reportRoleUser() === 'direksi';
    // Direksi can open other sections explicitly through the category buttons.
    if ($director) return array_column($template['slides'] ?? [], 'id');
    $allowed = [];
    $catalog = portalFeatureCatalog();
    foreach ($template['routes'] ?? [] as $route => $ids) {
        [$report, $tab] = array_pad(explode('|', $route, 2), 2, '');
        $granted = false;
        foreach ($catalog as $key => $feature) {
            if (!str_starts_with($key, 'dashboard:') || strcasecmp($feature['label'], $report) !== 0) continue;
            $granted = $director
                ? in_array($key, ['dashboard:selling-in','dashboard:selling-out','dashboard:unit-in','dashboard:unit-out','dashboard:mcm'], true) && $tab !== 'MTM'
                : reportPermission($key);
            if (!$director && reportRestricted()) {
                $granted = $granted && in_array(strtoupper($tab), reportAllowedTabs(), true);
            }
        }
        if ($granted) foreach ($ids as $id) $allowed[$id] = true;
    }
    // Sections without a dashboard transfer route still follow their owning feature.
    foreach ($template['slides'] ?? [] as $slide) {
        $label = strtoupper(trim(($slide['subtitle'] ?? '') ?: ($slide['title'] ?? '')));
        $feature = null;
        if (preg_match('/MCM|DCM/', $label)) $feature = 'mcm';
        elseif (preg_match('/REVENUE|SELLING OUT|SELLING IN/', $label) && !str_contains($label, 'MTM')) $feature = 'selling-out';
        elseif (str_contains($label,'UPB KX')) $feature = 'upb-konimex';
        elseif (str_contains($label,'UPB MNJ')) $feature = 'upb-mnj';
        elseif (str_contains($label,'DOI FINISHED')) $feature = 'doi-finished';
        elseif (str_contains($label,'STOK NEAR ED')) $feature = 'near-ed';
        elseif (str_contains($label,'BRANCH AVAILABILITY')) $feature = 'branch-availability';
        elseif (str_contains($label,'COST SAVING')) $feature = 'cost-saving';
        elseif (str_contains($label,'SERVICE LEVEL')) $feature = 'service-level';
        elseif (str_contains($label,'OTF') || str_contains($label,'LAUNCH')) $feature = 'formulation';
        elseif (str_contains($label,'KELUHAN') || str_contains($label,'COMPLAIN') || str_contains($label,'RECALL')) $feature = 'compliance';
        $routed = false;
        foreach ($template['routes'] ?? [] as $ids) if (in_array($slide['id'], $ids, true)) $routed = true;
        if (!$routed && !preg_match('/RISALAH|DEFINISI/', $label) && $feature && ($director ? in_array($feature,['mcm','selling-out'],true) : !reportRestricted() && reportPermission('dashboard:'.$feature))) $allowed[$slide['id']] = true;
    }
    if (!$director && reportRestricted()) {
        $singleGb = preg_match('/^gb ([1-6])$/D', reportRoleUser(), $match) ? (int)$match[1] : null;
        foreach ($template['slides'] ?? [] as $slide) {
            $label = strtoupper(($slide['subtitle'] ?? '') ?: ($slide['title'] ?? ''));
            // Shared division prose cannot be safely split into individual GB data.
            if ($singleGb && !preg_match('/GB\s*'.$singleGb.'\b/', $label)) unset($allowed[$slide['id']]);
        }
    }
    return array_keys($allowed);
}
function tmBodVisibleTemplate(?array $template): ?array {
    if (!$template || tmBodFullView()) return $template;
    $allowed = array_flip(tmBodVisibleIds($template));
    $template['slides'] = array_values(array_filter($template['slides'], static fn($s) => isset($allowed[$s['id']])));
    foreach ($template['routes'] as $route => $ids) $template['routes'][$route] = array_values(array_filter($ids, static fn($id) => isset($allowed[$id])));
    return $template;
}
function tmBodVisibleContent(?array $content, array $template, string $quarter): ?array {
    if (!$content || tmBodFullView()) return $content;
    $allowed = array_flip(tmBodVisibleIds($template));
    $custom = [];
    $pending = $content[$quarter.'-custom-slides'] ?? [];
    do {
        $changed = false;
        foreach ($pending as $i => $item) if (isset($allowed[$item['after'] ?? ''])) {
            $custom[] = $item; $allowed[$item['id']] = true; unset($pending[$i]); $changed = true;
        }
    } while ($changed);
    $ids = $content[$quarter.'-section-ids'] ?? array_column($template['slides'], 'id');
    $values = $content[$quarter.'-section-values'] ?? [];
    foreach ($ids as $i => $id) if (!array_key_exists($id, $values)) $values[$id] = $content[$quarter][$i] ?? '';
    $values = array_intersect_key($values, $allowed);
    $ids = array_values(array_filter($ids, static fn($id) => isset($allowed[$id])));
    return [$quarter => array_map(static fn($id) => $values[$id] ?? '', $ids), $quarter.'-section-ids' => $ids,
        $quarter.'-section-values' => (object)$values, $quarter.'-custom-slides' => $custom];
}
