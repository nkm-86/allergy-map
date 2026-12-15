<?php require __DIR__ . '/visit-page-header.php'; ?>
        <section class="visit-page visit-form-page">
            <h1><?= authEscape($title) ?></h1>
            <p class="visit-store"><?= authEscape($restaurantName) ?></p>
            <form method="post" class="visit-form">
                <input type="hidden" name="csrf" value="<?= authEscape($authLogoutToken) ?>">
                <?php if ($deleting): ?>
                    <p><?= authEscape($fields['visited_on']) ?> の訪問記録を削除しますか？</p>
                    <?php if ($fields['meal_name'] !== ''): ?><p><?= authEscape($fields['meal_name']) ?></p><?php endif; ?>
                <?php else: ?>
                    <?php if ($creating): ?><input type="hidden" name="submission" value="<?= authEscape($nonce) ?>"><?php endif; ?>
                    <p>訪問記録は自分だけが閲覧できます。</p>
                    <?php
                    $inputs = [
                        'visited_on' => '訪問日',
                        'meal_name' => '注文した料理（任意・200文字まで）',
                        'memo' => '自分用メモ（任意・2,000文字まで）',
                    ];
                    foreach ($inputs as $key => $label):
                        $errorAttributes = isset($errors[$key]) ? ' aria-invalid="true" aria-describedby="error-' . $key . '"' : '';
                    ?>
                        <div class="visit-field">
                            <label for="<?= $key ?>"><?= $label ?></label>
                            <?php if ($key === 'memo'): ?>
                                <textarea id="memo" name="memo" rows="6" maxlength="4000"<?= $errorAttributes ?>><?= "\n" . authEscape($fields[$key]) ?></textarea>
                            <?php elseif ($key === 'visited_on'): ?>
                                <input id="visited_on" name="visited_on" type="date" required max="<?= $today ?>"
                                    value="<?= authEscape($fields[$key]) ?>"<?= $errorAttributes ?>>
                            <?php else: ?>
                                <input id="meal_name" name="meal_name" maxlength="400" value="<?= authEscape($fields[$key]) ?>"<?= $errorAttributes ?>>
                            <?php endif; ?>
                            <?php if (isset($errors[$key])): ?>
                                <p class="visit-error" id="error-<?= $key ?>"><?= authEscape($errors[$key]) ?></p>
                            <?php endif; ?>
                        </div>
                    <?php endforeach; ?>
                <?php endif; ?>
                <div class="visit-actions">
                    <button class="visit-button visit-button--primary" type="submit"><?= $deleting ? '削除する' : '保存する' ?></button>
                    <a class="visit-button" href="<?= $creating ? 'detail.php?id=' . $restaurantId : 'visits.php' ?>">キャンセル</a>
                </div>
            </form>
        </section>
<?php require __DIR__ . '/visit-page-footer.php'; ?>
