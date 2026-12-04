<?php if (!empty($config->errors)): ?>
    <div class="alert danger without-icon mb-20" role="alert" style="display:block">
        <?php foreach ($config->errors as $message): ?>
            <p><?= e($message) ?></p>
        <?php endforeach; ?>
    </div>
<?php endif; ?>
