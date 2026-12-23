const WA_NUMBER = "6281230340757";
let cart = JSON.parse(localStorage.getItem("tongga_cart")) || [];

function formatRp(num) {
    return "Rp " + Number(num).toLocaleString("id-ID");
}

function saveCart() {
    localStorage.setItem("tongga_cart", JSON.stringify(cart));
    const totalQty = cart.reduce((sum, item) => sum + item.qty, 0);
    const badge = document.getElementById("cartBadge");
    if (badge) badge.textContent = totalQty;
}

// Fitur WA Terpisah di Atas: untuk tanya-tanya atau inden barang
function openGeneralWA() {
    const nama = (typeof CURRENT_USER !== "undefined" && CURRENT_USER) ? CURRENT_USER : "Pelanggan";
    const msg = `Halo *TONGGA iSTORE*, saya *${nama}*.\nSaya mau tanya-tanya / inden unit yang tidak ready di katalog.\n\nUnit / seri yang dicari:\n`;
    window.open(`https://wa.me/${WA_NUMBER}?text=${encodeURIComponent(msg)}`, "_blank");
}

document.addEventListener("DOMContentLoaded", () => {
    saveCart();

    const mainButtons = document.querySelectorAll(".main-filter");
    const subFilterBar = document.getElementById("subFilterBar");
    const productCards = document.querySelectorAll(".card");

    function filterCards(mainCat, subCat = "all") {
        const m = mainCat.toLowerCase();
        const s = subCat.toLowerCase();

        productCards.forEach(card => {
            const rawSeries = (card.getAttribute("data-series") || "").toLowerCase();
            if (m === "all") {
                card.style.display = "flex";
            } else if (s === "all") {
                card.style.display = (rawSeries === m || rawSeries.startsWith(m + " -")) ? "flex" : "none";
            } else {
                card.style.display = (rawSeries === `${m} - ${s}`) ? "flex" : "none";
            }
        });
    }

    mainButtons.forEach(btn => {
        btn.addEventListener("click", () => {
            mainButtons.forEach(b => b.classList.remove("active"));
            btn.classList.add("active");

            const mainCat = btn.getAttribute("data-main");
            filterCards(mainCat, "all");

            const subs = (typeof CATEGORY_MAP !== "undefined" && CATEGORY_MAP[mainCat]) ? CATEGORY_MAP[mainCat] : [];
            if (mainCat === "all" || subs.length === 0) {
                subFilterBar.style.display = "none";
                subFilterBar.innerHTML = "";
            } else {
                subFilterBar.style.display = "flex";
                subFilterBar.innerHTML = `
                    <button type="button" class="filter-btn sub-filter active" data-sub="all" style="font-size:0.82rem; padding:0.4rem 0.9rem;">Semua ${mainCat}</button>
                    ${subs.map(s => `<button type="button" class="filter-btn sub-filter" data-sub="${s}" style="font-size:0.82rem; padding:0.4rem 0.9rem;">${s}</button>`).join("")}
                `;

                subFilterBar.querySelectorAll(".sub-filter").forEach(subBtn => {
                    subBtn.addEventListener("click", () => {
                        subFilterBar.querySelectorAll(".sub-filter").forEach(sb => sb.classList.remove("active"));
                        subBtn.classList.add("active");
                        filterCards(mainCat, subBtn.getAttribute("data-sub"));
                    });
                });
            }
        });
    });
});

function closeModal(id) {
    document.getElementById(id).classList.remove("show");
}

function openSpec(product) {
    document.getElementById("specImg").src = product.image_url;
    document.getElementById("specName").textContent = product.name;
    document.getElementById("specPrice").textContent = formatRp(product.price);
    document.getElementById("specSeries").textContent = product.series;
    document.getElementById("specStorage").textContent = product.storage;
    document.getElementById("specCond").textContent = product.condition_status;
    document.getElementById("specBH").textContent = product.battery_health;

    document.getElementById("specAddBtn").onclick = () => {
        addToCart(product.id, product.name, product.storage, Number(product.price));
        closeModal("specModal");
    };

    document.getElementById("specModal").classList.add("show");
}

function addToCart(id, name, storage, price) {
    const existing = cart.find(item => item.id === id);
    if (existing) {
        existing.qty += 1;
    } else {
        cart.push({ id, name, storage, price, qty: 1 });
    }
    saveCart();
    openCart();
}

function updateQty(id, delta) {
    const item = cart.find(i => i.id === id);
    if (!item) return;
    item.qty += delta;
    if (item.qty <= 0) {
        cart = cart.filter(i => i.id !== id);
    }
    saveCart();
    renderCart();
}

function removeFromCart(id) {
    cart = cart.filter(i => i.id !== id);
    saveCart();
    renderCart();
}

function clearCart() {
    if (cart.length === 0) return;
    if (confirm("Kosongkan semua isi keranjang?")) {
        cart = [];
        saveCart();
        renderCart();
    }
}

function openCart() {
    renderCart();
    document.getElementById("cartModal").classList.add("show");
}

function renderCart() {
    const container = document.getElementById("cartItems");
    const totalEl = document.getElementById("cartTotal");

    if (cart.length === 0) {
        container.innerHTML = `<p style="color:var(--muted); text-align:center; padding:1.5rem 0;">Keranjang masih kosong.</p>`;
        totalEl.textContent = "Rp 0";
        return;
    }

    let total = 0;
    container.innerHTML = cart.map(item => {
        const sub = item.price * item.qty;
        total += sub;
        return `
            <div class="cart-item">
                <div style="flex:1; min-width:0;">
                    <strong>${item.name}</strong><br>
                    <small style="color:var(--muted);">${item.storage} • ${formatRp(item.price)}</small>
                </div>
                <div class="qty-control">
                    <button type="button" class="qty-btn" onclick="updateQty(${item.id}, -1)">-</button>
                    <span>${item.qty}</span>
                    <button type="button" class="qty-btn" onclick="updateQty(${item.id}, 1)">+</button>
                    <button type="button" class="btn btn-danger" style="padding:0.25rem 0.5rem; margin-left:0.2rem;" onclick="removeFromCart(${item.id})" title="Hapus produk">🗑️</button>
                </div>
            </div>
        `;
    }).join("");

    totalEl.textContent = formatRp(total);
}

async function saveOrderToDB(invoice, buyer, total, method) {
    try {
        await fetch("save_order.php", {
            method: "POST",
            headers: { "Content-Type": "application/json" },
            body: JSON.stringify({
                invoice: invoice,
                buyer: buyer,
                total: total,
                method: method,
                items: cart
            })
        });
    } catch (e) {
        console.error("Gagal menyimpan pesanan:", e);
    }
}

async function checkoutWA() {
    if (cart.length === 0) {
        alert("Keranjang masih kosong!");
        return;
    }
    const buyer = document.getElementById("buyerName").value.trim() || "Pelanggan";
    const inv = "TG-" + Date.now().toString().slice(-6);

    let msg = `Halo *TONGGA iSTORE*, saya mau pesan:\n`;
    msg += `No. Invoice: ${inv}\n`;
    msg += `Nama: ${buyer}\n\n`;

    let total = 0;
    cart.forEach((item, idx) => {
        const sub = item.price * item.qty;
        total += sub;
        msg += `${idx + 1}. ${item.name} (${item.storage}) x${item.qty} = ${formatRp(sub)}\n`;
    });

    msg += `\n*Total: ${formatRp(total)}*`;

    await saveOrderToDB(inv, buyer, total, "WhatsApp");
    window.open(`https://wa.me/${WA_NUMBER}?text=${encodeURIComponent(msg)}`, "_blank");
}

async function showNota() {
    if (cart.length === 0) {
        alert("Keranjang masih kosong!");
        return;
    }
    const buyer = document.getElementById("buyerName").value.trim() || "Pelanggan";
    const now = new Date().toLocaleString("id-ID");
    const inv = "TG-" + Date.now().toString().slice(-6);

    let total = 0;
    const rows = cart.map(item => {
        const sub = item.price * item.qty;
        total += sub;
        return `
            <div class="nota-row">
                <span>${item.name} (${item.storage}) x${item.qty}</span>
                <span>${formatRp(sub)}</span>
            </div>
        `;
    }).join("");

    await saveOrderToDB(inv, buyer, total, "Cetak Nota");

    document.getElementById("notaContent").innerHTML = `
        <div class="nota-header">
            <h3 style="margin:0;">TONGGA iSTORE</h3>
            <div>Nota Pembelian</div>
            <div>No: ${inv} | ${now}</div>
            <div>Pembeli: ${buyer}</div>
        </div>
        ${rows}
        <div class="nota-row nota-total">
            <span>TOTAL</span>
            <span>${formatRp(total)}</span>
        </div>
        <div style="text-align:center; margin-top:1rem; font-size:0.78rem; color:#555;">
            Terima kasih telah berbelanja!<br>
            WA: 081230340757
        </div>
    `;

    closeModal("cartModal");
    document.getElementById("notaModal").classList.add("show");
}