</main>
<?php require __DIR__.'/site-footer.php'; ?>
<?php if ($waNumber && $db->getAppSetting('whatsapp_support_enabled','0')==='1'): ?><a class="support" href="https://wa.me/<?= $waNumber ?>" aria-label="WhatsApp support"><i class="fa-brands fa-whatsapp"></i></a><?php endif ?>
</body></html>
