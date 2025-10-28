<?php
/** @var array $record */
/** @var array $steps */
$api = $record['api'];
$parameters = $record['parameters'];
?>
<section class="wizard wizard--complete">
    <header class="wizard__header">
        <h1>API 创建完成</h1>
        <p>以下为刚刚发布的接口信息，可返回列表或继续新建。</p>
    </header>

    <article class="summary">
        <h2><?= htmlspecialchars($api['name'] ?? '未命名接口', ENT_QUOTES, 'UTF-8') ?></h2>
        <dl class="summary__grid">
            <div>
                <dt>版本</dt>
                <dd><?= htmlspecialchars($api['version'] ?? '-', ENT_QUOTES, 'UTF-8') ?></dd>
            </div>
            <div>
                <dt>请求方法</dt>
                <dd><?= htmlspecialchars($api['method'] ?? '-', ENT_QUOTES, 'UTF-8') ?></dd>
            </div>
            <div>
                <dt>请求地址</dt>
                <dd><?= htmlspecialchars($api['endpoint'] ?? '-', ENT_QUOTES, 'UTF-8') ?></dd>
            </div>
            <div>
                <dt>发布环境</dt>
                <?php $envMap = ['dev' => '开发环境', 'staging' => '预发布环境', 'production' => '生产环境']; ?>
                <dd><?= htmlspecialchars($envMap[$api['publish_environment']] ?? '-', ENT_QUOTES, 'UTF-8') ?></dd>
            </div>
            <div>
                <dt>状态</dt>
                <dd><?= htmlspecialchars($api['status'] ?? '-', ENT_QUOTES, 'UTF-8') ?></dd>
            </div>
            <div>
                <dt>创建时间</dt>
                <dd><?= htmlspecialchars($api['created_at'] ?? '-', ENT_QUOTES, 'UTF-8') ?></dd>
            </div>
        </dl>

        <?php if (!empty($api['description'])): ?>
            <section>
                <h3>接口描述</h3>
                <p><?= nl2br(htmlspecialchars($api['description'], ENT_QUOTES, 'UTF-8')) ?></p>
            </section>
        <?php endif; ?>

        <section>
            <h3>响应示例</h3>
            <pre class="code-block"><?= htmlspecialchars($api['response_example'] ?? '{}', ENT_QUOTES, 'UTF-8') ?></pre>
        </section>

        <section>
            <h3>请求参数</h3>
            <?php if (empty($parameters)): ?>
                <p>暂无参数。</p>
            <?php else: ?>
                <table class="table">
                    <thead>
                        <tr>
                            <th>名称</th>
                            <th>类型</th>
                            <th>必填</th>
                            <th>说明</th>
                            <th>示例</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($parameters as $parameter): ?>
                            <tr>
                                <td><?= htmlspecialchars($parameter['name'] ?? '-', ENT_QUOTES, 'UTF-8') ?></td>
                                <td><?= htmlspecialchars($parameter['type'] ?? '-', ENT_QUOTES, 'UTF-8') ?></td>
                                <td><?= !empty($parameter['is_required']) ? '是' : '否' ?></td>
                                <td><?= htmlspecialchars($parameter['description'] ?? '-', ENT_QUOTES, 'UTF-8') ?></td>
                                <td><?= htmlspecialchars($parameter['example'] ?? '-', ENT_QUOTES, 'UTF-8') ?></td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            <?php endif; ?>
        </section>

        <?php if (!empty($api['publish_notes'])): ?>
            <section>
                <h3>发布说明</h3>
                <p><?= nl2br(htmlspecialchars($api['publish_notes'], ENT_QUOTES, 'UTF-8')) ?></p>
            </section>
        <?php endif; ?>
    </article>

    <footer class="wizard__actions wizard__actions--center">
        <a href="/?step=1" class="button button--primary">继续新建 API</a>
    </footer>
</section>
