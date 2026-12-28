    </main>
    <footer class="text-center text-muted small py-3 border-top bg-white no-print">
      &copy; <?= date('Y') ?> Kantin UNIDA Food Court — Sistem Informasi Pengelolaan Kantin Berbasis Web
    </footer>
  </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
<?php if (!empty($extraScript)): ?>
  <script src="<?= e($extraScript) ?>"></script>
<?php endif; ?>
</body>
</html>
