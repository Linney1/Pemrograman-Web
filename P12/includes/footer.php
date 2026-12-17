    </div>
  </main>

  <footer class="ppdb-footer py-4">
    <div class="container">
      <div class="d-flex flex-column flex-md-row justify-content-between align-items-md-center gap-2">
        <div>
          <strong class="text-dark">SMK Nusantara</strong> &middot; Sistem Penerimaan Peserta Didik Baru (PPDB Online)
        </div>
        <div>
          Pertemuan 12 &middot; Upload Pas Foto 3&times;4 (PHP PDO, <code>$_FILES</code> &amp; Bootstrap 5)
        </div>
      </div>
    </div>
  </footer>

  <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js" integrity="sha384-YvpcrYf0tY3lHB60NNkmXc5s9fDVZLESaAA55NDzOxhy9GkcIdslK1eN7N6jIeHz" crossorigin="anonymous"></script>
  <?php if (!empty($extraScripts)): ?>
    <?= $extraScripts ?>
  <?php endif; ?>
</body>
</html>
