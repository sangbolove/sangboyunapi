<?php
/** @var array $publish */
/** @var array $errors */
?>
<div class="form-section">
    <h2>步骤四：发布设置</h2>
    <p class="section-description">选择发布环境并填写必要说明，确认后即完成接口创建。</p>

    <div class="form-group<?= isset($errors['environment']) ? ' form-group--error' : '' ?>">
        <label for="publish-environment">发布环境<span class="required">*</span></label>
        <?php $selectedEnvironment = $publish['environment'] ?? ''; ?>
        <select id="publish-environment" name="environment">
            <option value="">请选择</option>
            <option value="dev" <?= $selectedEnvironment === 'dev' ? 'selected' : '' ?>>开发环境</option>
            <option value="staging" <?= $selectedEnvironment === 'staging' ? 'selected' : '' ?>>预发布环境</option>
            <option value="production" <?= $selectedEnvironment === 'production' ? 'selected' : '' ?>>生产环境</option>
        </select>
        <?php if (isset($errors['environment'])): ?>
            <p class="form-error"><?= htmlspecialchars($errors['environment'], ENT_QUOTES, 'UTF-8') ?></p>
        <?php endif; ?>
    </div>

    <div class="form-group">
        <label for="publish-notes">发布说明</label>
        <textarea id="publish-notes" name="notes" rows="4" placeholder="说明发布注意事项或审批信息。"><?= htmlspecialchars($publish['notes'] ?? '', ENT_QUOTES, 'UTF-8') ?></textarea>
    </div>

    <div class="alert alert-info">
        <p>完成发布后，将自动写入 API 表及参数表。</p>
    </div>
</div>
