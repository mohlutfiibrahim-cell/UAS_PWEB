<?php
/**
 * RO GALON - Pintu masuk root proyek.
 * Mengarahkan http://localhost/ro-galoon/ ke landing page publik.
 */
header('Location: public/index.php', true, 302);
exit;
