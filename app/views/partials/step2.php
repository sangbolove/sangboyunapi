<?php
/** @var array $parameters */
/** @var array $errors */
?>
<div class="form-section">
    <h2>步骤二：请求参数</h2>
    <p class="section-description">根据需要维护请求参数，至少可以保留一行备用。</p>

    <?php if (!empty($errors['parameters'])): ?>
        <div class="alert alert-error">请完善标红的参数信息。</div>
    <?php endif; ?>

    <div class="parameter-list" data-next-index="<?= count($parameters) ?>">
        <?php foreach ($parameters as $index => $parameter): ?>
            <?php $rowErrors = $errors['parameters'][$index] ?? []; ?>
            <div class="parameter-row" data-index="<?= $index ?>">
                <div class="form-row">
                    <div class="form-group<?= isset($rowErrors['name']) ? ' form-group--error' : '' ?>">
                        <label for="param-name-<?= $index ?>">参数名称</label>
                        <input id="param-name-<?= $index ?>" name="parameters[<?= $index ?>][name]" type="text" value="<?= htmlspecialchars($parameter['name'] ?? '', ENT_QUOTES, 'UTF-8') ?>">
                        <?php if (isset($rowErrors['name'])): ?>
                            <p class="form-error"><?= htmlspecialchars($rowErrors['name'], ENT_QUOTES, 'UTF-8') ?></p>
                        <?php endif; ?>
                    </div>
                    <div class="form-group<?= isset($rowErrors['type']) ? ' form-group--error' : '' ?>">
                        <label for="param-type-<?= $index ?>">参数类型</label>
                        <?php $selectedType = $parameter['type'] ?? ''; ?>
                        <select id="param-type-<?= $index ?>" name="parameters[<?= $index ?>][type]">
                            <option value="">请选择</option>
                            <?php foreach (['string' => '字符串', 'integer' => '整数', 'float' => '浮点数', 'boolean' => '布尔', 'date' => '日期'] as $value => $label): ?>
                                <option value="<?= $value ?>" <?= $selectedType === $value ? 'selected' : '' ?>><?= $label ?></option>
                            <?php endforeach; ?>
                        </select>
                        <?php if (isset($rowErrors['type'])): ?>
                            <p class="form-error"><?= htmlspecialchars($rowErrors['type'], ENT_QUOTES, 'UTF-8') ?></p>
                        <?php endif; ?>
                    </div>
                    <div class="form-group form-group--checkbox">
                        <label class="checkbox-label">
                            <input type="checkbox" name="parameters[<?= $index ?>][required]" value="1" <?= !empty($parameter['required']) ? 'checked' : '' ?>>
                            必填
                        </label>
                    </div>
                </div>
                <div class="form-row">
                    <div class="form-group">
                        <label for="param-description-<?= $index ?>">说明</label>
                        <input id="param-description-<?= $index ?>" name="parameters[<?= $index ?>][description]" type="text" value="<?= htmlspecialchars($parameter['description'] ?? '', ENT_QUOTES, 'UTF-8') ?>">
                    </div>
                    <div class="form-group">
                        <label for="param-example-<?= $index ?>">示例值</label>
                        <input id="param-example-<?= $index ?>" name="parameters[<?= $index ?>][example]" type="text" value="<?= htmlspecialchars($parameter['example'] ?? '', ENT_QUOTES, 'UTF-8') ?>">
                    </div>
                </div>
                <button type="button" class="button button--text parameter-remove" data-action="remove">删除</button>
            </div>
        <?php endforeach; ?>
    </div>

    <button type="button" class="button button--secondary parameter-add" data-action="add">新增参数</button>

    <template id="parameter-row-template">
        <div class="parameter-row" data-index="__INDEX__">
            <div class="form-row">
                <div class="form-group">
                    <label for="param-name-__INDEX__">参数名称</label>
                    <input id="param-name-__INDEX__" name="parameters[__INDEX__][name]" type="text">
                </div>
                <div class="form-group">
                    <label for="param-type-__INDEX__">参数类型</label>
                    <select id="param-type-__INDEX__" name="parameters[__INDEX__][type]">
                        <option value="">请选择</option>
                        <option value="string">字符串</option>
                        <option value="integer">整数</option>
                        <option value="float">浮点数</option>
                        <option value="boolean">布尔</option>
                        <option value="date">日期</option>
                    </select>
                </div>
                <div class="form-group form-group--checkbox">
                    <label class="checkbox-label">
                        <input type="checkbox" name="parameters[__INDEX__][required]" value="1">
                        必填
                    </label>
                </div>
            </div>
            <div class="form-row">
                <div class="form-group">
                    <label for="param-description-__INDEX__">说明</label>
                    <input id="param-description-__INDEX__" name="parameters[__INDEX__][description]" type="text">
                </div>
                <div class="form-group">
                    <label for="param-example-__INDEX__">示例值</label>
                    <input id="param-example-__INDEX__" name="parameters[__INDEX__][example]" type="text">
                </div>
            </div>
            <button type="button" class="button button--text parameter-remove" data-action="remove">删除</button>
        </div>
    </template>
</div>
