document.addEventListener('DOMContentLoaded', () => {
  const menuCards      = document.querySelectorAll('.menu-card');
  const categoryBtns   = document.querySelectorAll('.filter-kategori');
  const searchInput    = document.getElementById('searchMenu');
  const cartContainer  = document.getElementById('cartItems');
  const totalDisplay   = document.getElementById('totalDisplay');
  const kembalianDisp  = document.getElementById('kembalianDisplay');
  const metodeSelect   = document.getElementById('metodeBayar');
  const bayarInput     = document.getElementById('jumlahBayar');
  const itemsJsonInput = document.getElementById('itemsJson');
  const clearCartBtn   = document.getElementById('clearCart');
  const checkoutForm   = document.getElementById('checkoutForm');
  const quickCashBtns  = document.querySelectorAll('.quick-cash');
  const cartCountBadge = document.getElementById('cartCount');

  if (!checkoutForm) return;

  const cart = new Map();

  const formatRupiah = (n) => 'Rp ' + Number(n || 0).toLocaleString('id-ID');

  const getTotal = () => {
    let total = 0;
    cart.forEach((item) => {
      total += item.harga * item.qty;
    });
    return total;
  };

  const getTotalQty = () => {
    let qty = 0;
    cart.forEach((item) => {
      qty += item.qty;
    });
    return qty;
  };

  const updatePaymentUI = () => {
    const total = getTotal();
    totalDisplay.textContent = formatRupiah(total);
    cartCountBadge.textContent = getTotalQty() + ' item';

    if (metodeSelect.value === 'QRIS') {
      bayarInput.value = total;
      bayarInput.readOnly = true;
      kembalianDisp.textContent = formatRupiah(0);
      kembalianDisp.className = 'fw-bold text-success fs-5';
    } else {
      bayarInput.readOnly = false;
      const bayar = parseInt(bayarInput.value, 10) || 0;
      const kembali = bayar - total;
      if (total === 0) {
        kembalianDisp.textContent = formatRupiah(0);
        kembalianDisp.className = 'fw-bold text-secondary fs-5';
      } else if (kembali >= 0) {
        kembalianDisp.textContent = formatRupiah(kembali);
        kembalianDisp.className = 'fw-bold text-success fs-5';
      } else {
        kembalianDisp.textContent = 'Kurang ' + formatRupiah(Math.abs(kembali));
        kembalianDisp.className = 'fw-bold text-danger fs-6';
      }
    }
  };

  const renderCart = () => {
    cartContainer.innerHTML = '';

    if (cart.size === 0) {
      cartContainer.innerHTML =
        '<div class="text-center text-muted py-4 small">' +
        '<i class="bi bi-cart-x fs-2 d-block mb-1"></i>Belum ada menu dipilih.</div>';
      updatePaymentUI();
      return;
    }

    cart.forEach((item) => {
      const row = document.createElement('div');
      row.className = 'd-flex align-items-center justify-content-between gap-2 border-bottom py-2';

      const info = document.createElement('div');
      info.className = 'overflow-hidden flex-grow-1';
      const title = document.createElement('div');
      title.className = 'fw-semibold small text-truncate';
      title.textContent = item.nama;
      const sub = document.createElement('div');
      sub.className = 'text-muted';
      sub.style.fontSize = '0.78rem';
      sub.textContent = formatRupiah(item.harga) + ' × ' + item.qty + ' = ' + formatRupiah(item.harga * item.qty);
      info.appendChild(title);
      info.appendChild(sub);

      const controls = document.createElement('div');
      controls.className = 'd-flex align-items-center gap-1';

      const btnMin = document.createElement('button');
      btnMin.type = 'button';
      btnMin.className = 'btn btn-sm btn-outline-secondary px-2 py-0';
      btnMin.textContent = '-';
      btnMin.addEventListener('click', () => {
        if (item.qty > 1) {
          item.qty -= 1;
        } else {
          cart.delete(item.id);
        }
        renderCart();
      });

      const qtyBadge = document.createElement('span');
      qtyBadge.className = 'px-1 small fw-bold';
      qtyBadge.textContent = item.qty;

      const btnPlus = document.createElement('button');
      btnPlus.type = 'button';
      btnPlus.className = 'btn btn-sm btn-outline-secondary px-2 py-0';
      btnPlus.textContent = '+';
      btnPlus.addEventListener('click', () => {
        if (item.qty >= item.stok) {
          alert(`Stok "${item.nama}" tersisa ${item.stok}.`);
          return;
        }
        item.qty += 1;
        renderCart();
      });

      const btnDel = document.createElement('button');
      btnDel.type = 'button';
      btnDel.className = 'btn btn-sm btn-link text-danger p-0 ms-1';
      btnDel.innerHTML = '<i class="bi bi-trash"></i>';
      btnDel.addEventListener('click', () => {
        cart.delete(item.id);
        renderCart();
      });

      controls.append(btnMin, qtyBadge, btnPlus, btnDel);
      row.append(info, controls);
      cartContainer.appendChild(row);
    });

    updatePaymentUI();
  };

  menuCards.forEach((card) => {
    card.addEventListener('click', () => {
      const id    = parseInt(card.dataset.id, 10);
      const nama  = card.dataset.nama;
      const harga = parseInt(card.dataset.harga, 10);
      const stok  = parseInt(card.dataset.stok, 10);

      if (stok <= 0) {
        alert(`Stok "${nama}" sedang habis.`);
        return;
      }

      if (cart.has(id)) {
        const existing = cart.get(id);
        if (existing.qty >= stok) {
          alert(`Stok "${nama}" tersisa ${stok}.`);
          return;
        }
        existing.qty += 1;
      } else {
        cart.set(id, { id, nama, harga, stok, qty: 1 });
      }
      renderCart();
    });
  });

  let selectedKategori = 'all';

  const applyFilter = () => {
    const keyword = (searchInput.value || '').trim().toLowerCase();
    document.querySelectorAll('.menu-col').forEach((col) => {
      const katMatch = selectedKategori === 'all' || col.dataset.kategori === selectedKategori;
      const nameMatch = col.dataset.nama.toLowerCase().includes(keyword);
      col.style.display = katMatch && nameMatch ? '' : 'none';
    });
  };

  categoryBtns.forEach((btn) => {
    btn.addEventListener('click', () => {
      categoryBtns.forEach((b) => b.classList.remove('active'));
      btn.classList.add('active');
      selectedKategori = btn.dataset.kategori;
      applyFilter();
    });
  });

  searchInput.addEventListener('input', applyFilter);

  metodeSelect.addEventListener('change', updatePaymentUI);
  bayarInput.addEventListener('input', updatePaymentUI);

  quickCashBtns.forEach((btn) => {
    btn.addEventListener('click', () => {
      if (metodeSelect.value === 'QRIS') return;
      const val = btn.dataset.amount;
      bayarInput.value = val === 'pas' ? getTotal() : parseInt(val, 10);
      updatePaymentUI();
    });
  });

  clearCartBtn.addEventListener('click', () => {
    if (cart.size === 0) return;
    if (confirm('Kosongkan semua item di keranjang?')) {
      cart.clear();
      bayarInput.value = '';
      renderCart();
    }
  });

  checkoutForm.addEventListener('submit', (e) => {
    if (cart.size === 0) {
      e.preventDefault();
      alert('Pilih minimal satu menu terlebih dahulu.');
      return;
    }

    const total = getTotal();
    const bayar = parseInt(bayarInput.value, 10) || 0;

    if (metodeSelect.value === 'Tunai' && bayar < total) {
      e.preventDefault();
      alert('Jumlah uang bayar kurang dari total belanja.');
      bayarInput.focus();
      return;
    }

    const payload = Array.from(cart.values()).map((item) => ({
      id: item.id,
      qty: item.qty,
    }));
    itemsJsonInput.value = JSON.stringify(payload);
  });

  renderCart();
});
