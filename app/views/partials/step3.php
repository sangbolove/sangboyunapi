<?php
/** @var string $responseExample */
/** @var array $errors */
?>
<div class="form-section">
    <h2>步骤三：响应示例</h2>
    <p class="section-description">请提供接口响应的 JSON 示例，便于使用方理解数据结构。</p>
    <div class="form-group<?= isset($errors['response_example']) ? ' form-group--error' : '' ?>">
        <label for="response-example">响应示例<span class="required">*</span></label>
        <textarea id="response-example" name="response_example" rows="10" placeholder='{"success":true}' class="code-block"><?= htmlspecialchars($responseExample ?? '', ENT_QUOTES, 'UTF-8') ?></textarea>
        <?php if (isset($errors['response_example'])): ?>
            <p class="form-error"><?= htmlspecialchars($errors['response_example'], ENT_QUOTES, 'UTF-8') ?></p>
        <?php endif; ?>
    </div>
</div>
