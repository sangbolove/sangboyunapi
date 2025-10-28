<?php
/** @var array $basic */
/** @var array $errors */
?>
<div class="form-section">
    <h2>步骤一：基础信息</h2>
    <div class="form-group<?= isset($errors['name']) ? ' form-group--error' : '' ?>">
        <label for="api-name">API 名称<span class="required">*</span></label>
        <input id="api-name" name="name" type="text" value="<?= htmlspecialchars($basic['name'] ?? '', ENT_QUOTES, 'UTF-8') ?>">
        <?php if (isset($errors['name'])): ?>
            <p class="form-error"><?= htmlspecialchars($errors['name'], ENT_QUOTES, 'UTF-8') ?></p>
        <?php endif; ?>
    </div>

    <div class="form-row">
        <div class="form-group<?= isset($errors['version']) ? ' form-group--error' : '' ?>">
            <label for="api-version">版本<span class="required">*</span></label>
            <input id="api-version" name="version" type="text" value="<?= htmlspecialchars($basic['version'] ?? '', ENT_QUOTES, 'UTF-8') ?>">
            <?php if (isset($errors['version'])): ?>
                <p class="form-error"><?= htmlspecialchars($errors['version'], ENT_QUOTES, 'UTF-8') ?></p>
            <?php endif; ?>
        </div>
        <div class="form-group<?= isset($errors['method']) ? ' form-group--error' : '' ?>">
            <label for="api-method">请求方法<span class="required">*</span></label>
            <?php $selectedMethod = $basic['method'] ?? ''; ?>
            <select id="api-method" name="method">
                <option value="">请选择</option>
                <?php foreach (['GET', 'POST', 'PUT', 'DELETE'] as $method): ?>
                    <option value="<?= $method ?>" <?= $selectedMethod === $method ? 'selected' : '' ?>><?= $method ?></option>
                <?php endforeach; ?>
            </select>
            <?php if (isset($errors['method'])): ?>
                <p class="form-error"><?= htmlspecialchars($errors['method'], ENT_QUOTES, 'UTF-8') ?></p>
            <?php endif; ?>
        </div>
    </div>

    <div class="form-group<?= isset($errors['endpoint']) ? ' form-group--error' : '' ?>">
        <label for="api-endpoint">接口地址<span class="required">*</span></label>
        <input id="api-endpoint" name="endpoint" type="text" placeholder="例如 /v1/users" value="<?= htmlspecialchars($basic['endpoint'] ?? '', ENT_QUOTES, 'UTF-8') ?>">
        <?php if (isset($errors['endpoint'])): ?>
            <p class="form-error"><?= htmlspecialchars($errors['endpoint'], ENT_QUOTES, 'UTF-8') ?></p>
        <?php endif; ?>
    </div>

    <div class="form-group">
        <label for="api-description">接口描述</label>
        <textarea id="api-description" name="description" rows="4"><?= htmlspecialchars($basic['description'] ?? '', ENT_QUOTES, 'UTF-8') ?></textarea>
    </div>
</div>
