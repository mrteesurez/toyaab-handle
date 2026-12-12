<?php /** Admin handles search, ownership inspection, reservation & release (Phase 11.1). */ ?>
<section class="admin-shell">
    <?php require th_config('paths.views') . '/partials/flash.php'; ?>

    <header class="admin-head">
        <div>
            <p class="dash-label">Administration</p>
            <h1 class="admin-title">Handles &amp; Reservations</h1>
            <p class="muted dash-sub">Search handles, inspect ownership, reserve or protect names, and release claimed handles.</p>
        </div>
    </header>

    <?php require th_config('paths.views') . '/admin/partials/nav.php'; ?>

    <section class="dash-card">
        <h2>Inspect handle ownership</h2>
        <form class="admin-filter" method="get" action="/admin/handles">
            <div class="field">
                <label for="h-lookup">Exact handle</label>
                <div class="input-prefix">
                    <span>@</span>
                    <input id="h-lookup" type="text" name="lookup" value="<?= e($lookup) ?>" placeholder="toheeb" autocomplete="off">
                </div>
            </div>
            <button class="btn btn-primary" type="submit">Inspect</button>
        </form>

        <?php if ($lookupResult !== null): ?>
            <div class="admin-section-gap">
                <hr class="admin-sep">
                <h3 class="admin-heading-sm">@<?= e($lookupResult['handle']) ?></h3>
                <dl class="detail-grid">
                    <dt>System config</dt>
                    <dd><?= $lookupResult['in_config'] ? '<span class="admin-badge is-danger">Protected in config/reserved_handles.php</span>' : 'Not in static config' ?></dd>
                    <dt>DB reservation</dt>
                    <dd>
                        <?php if ($lookupResult['reserved'] !== null): ?>
                            <span class="admin-badge <?= !empty($lookupResult['reserved']['is_protected']) ? 'is-danger' : 'is-warn' ?>">
                                <?= !empty($lookupResult['reserved']['is_protected']) ? 'Protected' : 'Reserved' ?>
                            </span>
                            <?php if (!empty($lookupResult['reserved']['reason'])): ?>
                                &mdash; <?= e((string) $lookupResult['reserved']['reason']) ?>
                            <?php endif; ?>
                        <?php else: ?>
                            None
                        <?php endif; ?>
                    </dd>
                    <dt>Account owner</dt>
                    <dd>
                        <?php if ($lookupResult['owner'] !== null): ?>
                            <?php $o = $lookupResult['owner']; ?>
                            <a href="/admin/users/view?id=<?= (int) $o['id'] ?>">
                                #<?= (int) $o['id'] ?> <?= e((string) $o['name']) ?>
                            </a>
                            (<?= e((string) $o['email']) ?>, status: <?= e(!empty($o['deleted_at']) ? 'deleted' : (string) $o['status']) ?>)
                        <?php else: ?>
                            Unclaimed
                        <?php endif; ?>
                    </dd>
                </dl>

                <div class="dash-actions">
                    <?php if ($lookupResult['owner'] !== null || $lookupResult['reserved'] !== null): ?>
                        <form class="inline-form" method="post" action="/admin/handles/release"
                              data-confirm="Release @<?= e($lookupResult['handle']) ?> from current ownership/DB reservation?">
                            <?= th_csrf_field() ?>
                            <input type="hidden" name="handle" value="<?= e($lookupResult['handle']) ?>">
                            <button class="btn btn-danger btn-sm" type="submit">
                                Release handle
                            </button>
                        </form>
                    <?php endif; ?>
                    <?php if (!$lookupResult['in_config'] && ($lookupResult['reserved'] === null || empty($lookupResult['reserved']['is_protected']))): ?>
                        <form class="inline-form" method="post" action="/admin/handles/protect"
                              data-confirm="Mark @<?= e($lookupResult['handle']) ?> as protected so no user can claim it?">
                            <?= th_csrf_field() ?>
                            <input type="hidden" name="handle" value="<?= e($lookupResult['handle']) ?>">
                            <input type="hidden" name="release_owner" value="<?= $lookupResult['owner'] !== null ? '1' : '0' ?>">
                            <button class="btn btn-secondary btn-sm" type="submit">
                                Mark protected<?= $lookupResult['owner'] !== null ? ' &amp; detach owner' : '' ?>
                            </button>
                        </form>
                    <?php endif; ?>
                </div>
            </div>
        <?php elseif ($lookup !== ''): ?>
            <p class="field-error admin-section-gap">Enter a valid handle (3-30 letters, numbers or underscores, starting with a letter).</p>
        <?php endif; ?>
    </section>

    <div class="admin-grid-2">
        <section class="dash-card">
            <h2>Reserve or protect a handle</h2>
            <form method="post" action="/admin/handles/reserve">
                <?= th_csrf_field() ?>
                <div class="field">
                    <label for="res-handle">Handle</label>
                    <div class="input-prefix">
                        <span>@</span>
                        <input id="res-handle" type="text" name="handle" maxlength="30" required placeholder="brandname">
                    </div>
                </div>
                <div class="field">
                    <label for="res-reason">Reason / note</label>
                    <input id="res-reason" type="text" name="reason" maxlength="255" placeholder="Brand protection, partner hold, ecosystem route...">
                </div>
                <label class="check">
                    <input type="checkbox" name="is_protected" value="1" checked>
                    <span>Mark as protected/reserved</span>
                </label>
                <label class="check">
                    <input type="checkbox" name="release_owner" value="1">
                    <span>Release from current account if already claimed</span>
                </label>
                <button class="btn btn-primary admin-btn-gap" type="submit">Save reservation</button>
            </form>
        </section>

        <section class="dash-card">
            <h2>Release a handle</h2>
            <p class="muted admin-note-sm">
                Detaches an assigned handle from its owner (keeping their account intact) and removes any database reservation.
                System handles in <code>config/reserved_handles.php</code> (<?= (int) $configCount ?> total) remain locked in config.
            </p>
            <form method="post" action="/admin/handles/release"
                  data-confirm="Release this handle so it can be claimed again?">
                <?= th_csrf_field() ?>
                <div class="field">
                    <label for="rel-handle">Handle to release</label>
                    <div class="input-prefix">
                        <span>@</span>
                        <input id="rel-handle" type="text" name="handle" maxlength="30" required placeholder="username">
                    </div>
                </div>
                <div class="field">
                    <label for="rel-note">Audit note</label>
                    <input id="rel-note" type="text" name="note" maxlength="255" placeholder="Approved handle release request...">
                </div>
                <button class="btn btn-danger" type="submit">
                    Release handle
                </button>
            </form>
        </section>
    </div>

    <section class="dash-card">
        <h2>Search claimed &amp; reserved handles</h2>
        <form class="admin-filter admin-table-gap" method="get" action="/admin/handles">
            <div class="field">
                <label for="h-q">Search prefix or substring</label>
                <input id="h-q" type="text" name="q" value="<?= e($query) ?>" placeholder="Handle, owner email, or reason">
            </div>
            <button class="btn btn-primary" type="submit">Search</button>
        </form>

        <h3 class="admin-heading-sm">Database reserved &amp; protected handles</h3>
        <?php if ($reservedList === []): ?>
            <p class="muted">No database-reserved handles match this filter (<?= (int) $configCount ?> static handles remain in config).</p>
        <?php else: ?>
            <div class="admin-table-wrap admin-table-gap">
                <table class="admin-table">
                    <thead>
                        <tr>
                            <th>Handle</th>
                            <th>Type</th>
                            <th>Reason</th>
                            <th>Reserved by</th>
                            <th>Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($reservedList as $rh): ?>
                            <tr>
                                <td><strong>@<?= e((string) $rh['handle']) ?></strong></td>
                                <td>
                                    <span class="admin-badge <?= !empty($rh['is_protected']) ? 'is-danger' : 'is-warn' ?>">
                                        <?= !empty($rh['is_protected']) ? 'Protected' : 'Reserved' ?>
                                    </span>
                                </td>
                                <td><?= e((string) ($rh['reason'] ?? '-')) ?></td>
                                <td><?= e((string) ($rh['reserved_by_username'] ? '@' . $rh['reserved_by_username'] : ($rh['reserved_by_name'] ?? '-'))) ?></td>
                                <td>
                                    <form class="inline-form" method="post" action="/admin/handles/release"
                                          data-confirm="Remove reservation for @<?= e((string) $rh['handle']) ?>?">
                                        <?= th_csrf_field() ?>
                                        <input type="hidden" name="handle" value="<?= e((string) $rh['handle']) ?>">
                                        <button class="btn btn-danger btn-sm" type="submit">Release</button>
                                    </form>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        <?php endif; ?>

        <h3 class="admin-heading-sm">Claimed user handles (<?= (int) $claimedTotal ?>)</h3>
        <?php if ($claimedList === []): ?>
            <p class="muted">No claimed handles matched this search.</p>
        <?php else: ?>
            <div class="admin-table-wrap">
                <table class="admin-table">
                    <thead>
                        <tr>
                            <th>Handle</th>
                            <th>Owner</th>
                            <th>Account status</th>
                            <th>Profile</th>
                            <th>Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($claimedList as $item): ?>
                            <?php $ownerStatus = !empty($item['deleted_at']) ? 'deleted' : (string) $item['status']; ?>
                            <tr>
                                <td>
                                    <strong>@<?= e((string) ($item['username_display'] ?: $item['username'])) ?></strong>
                                    <?php if (!empty($item['reserved_id'])): ?>
                                        <span class="admin-badge is-danger">protected</span>
                                    <?php endif; ?>
                                </td>
                                <td>
                                    <a href="/admin/users/view?id=<?= (int) $item['user_id'] ?>">
                                        <?= e((string) $item['name']) ?>
                                    </a><br>
                                    <span class="muted"><?= e((string) $item['email']) ?></span>
                                </td>
                                <td><span class="admin-badge <?= $ownerStatus === 'active' ? 'is-ok' : 'is-danger' ?>"><?= e($ownerStatus) ?></span></td>
                                <td>
                                    <?php if (!empty($item['profile_id'])): ?>
                                        <a href="/admin/profiles/view?id=<?= (int) $item['profile_id'] ?>">
                                            <?= e((string) ($item['visibility'] ?? 'public')) ?> / <?= e((string) ($item['moderation_status'] ?? 'approved')) ?>
                                        </a>
                                    <?php else: ?>
                                        <span class="muted">-</span>
                                    <?php endif; ?>
                                </td>
                                <td>
                                    <a class="btn btn-sm" href="/admin/handles?lookup=<?= rawurlencode((string) $item['username']) ?>">Inspect</a>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>

            <div class="admin-pagination">
                <span class="muted">Page <?= (int) $page ?> of <?= (int) $totalPages ?></span>
                <div class="dash-actions">
                    <?php if ($page > 1): ?>
                        <a class="btn btn-sm" href="/admin/handles?q=<?= rawurlencode($query) ?>&page=<?= $page - 1 ?>">Previous</a>
                    <?php endif; ?>
                    <?php if ($page < $totalPages): ?>
                        <a class="btn btn-sm" href="/admin/handles?q=<?= rawurlencode($query) ?>&page=<?= $page + 1 ?>">Next</a>
                    <?php endif; ?>
                </div>
            </div>
        <?php endif; ?>
    </section>
</section>
