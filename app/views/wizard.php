<?php
/** @var array $steps */
/** @var int $currentStep */
/** @var array $wizardData */
/** @var array $errors */
?>
<section class="wizard">
    <header class="wizard__header">
        <h1>D4 API 管理四步向导</h1>
        <p>按照步骤填写信息以创建 API 接口，可随时保存草稿。</p>
    </header>

    <ol class="wizard__steps">
        <?php foreach ($steps as $number => $label): ?>
            <?php
            $classes = ['wizard__step'];
            if ($number === $currentStep) {
                $classes[] = 'wizard__step--active';
            } elseif ($number < $currentStep) {
                $classes[] = 'wizard__step--completed';
            }
            $content = sprintf(
                '<span class="wizard__step-number">%d</span><span class="wizard__step-label">%s</span>',
                $number,
                htmlspecialchars($label, ENT_QUOTES, 'UTF-8')
            );
            ?>
            <li class="<?= implode(' ', $classes) ?>">
                <?php if ($number < $currentStep): ?>
                    <a href="/?step=<?= $number ?>" class="wizard__step-link"><?= $content ?></a>
                <?php else: ?>
                    <?= $content ?>
                <?php endif; ?>
            </li>
        <?php endforeach; ?>
    </ol>

    <?php if (!empty($errors['general'])): ?>
        <div class="alert alert-error">
            <?= htmlspecialchars($errors['general'], ENT_QUOTES, 'UTF-8') ?>
        </div>
    <?php endif; ?>

    <form method="post" class="wizard__form" novalidate>
        <input type="hidden" name="step" value="<?= $currentStep ?>">
        <?php
        $basic = $wizardData['basic'] ?? [];
        $parameters = $wizardData['parameters'] ?? [];
        if (!is_array($parameters)) {
            $parameters = [];
        }
        $responseExample = $wizardData['response_example'] ?? '';
        $publish = $wizardData['publish'] ?? [];
        ?>

        <?php include __DIR__ . '/partials/step' . $currentStep . '.php'; ?>

        <div class="wizard__actions">
            <div class="wizard__actions-left">
                <?php if ($currentStep > 1): ?>
                    <a href="/?step=<?= $currentStep - 1 ?>" class="button button--secondary">上一步</a>
                <?php endif; ?>
            </div>
            <div class="wizard__actions-right">
                <button type="submit" name="save_draft" value="1" class="button button--ghost">保存草稿</button>
                <button type="submit" class="button button--primary">
                    <?= $currentStep === 4 ? '发布 API' : '下一步' ?>
                </button>
            </div>
        </div>
    </form>
</section>
