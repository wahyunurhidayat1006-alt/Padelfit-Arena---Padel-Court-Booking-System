import streamlit as st

st.set_page_config(page_title="PadelFit Arena - Booking", layout="wide")

# Header & Navigasi
st.title("PadelFit Arena.")
st.caption("← Kembali ke Riwayat Booking | ID: #4")
st.divider()

# Status Pembayaran
col_status, col_btn = st.columns([3, 1])
with col_status:
    st.subheader("PFA-20260914-0002")
    st.warning("MENUNGGU PEMBAYARAN")
    st.caption("Dibuat pada 14 September 2026, 12:58 WIB • QR Code Token: PFAQR-1F683738D78A")

with col_btn:
    st.button("💬 Hubungi Admin WA", type="primary")

st.divider()

# Detail Booking & QR Code
left_col, right_col = st.columns([2, 1])

with left_col:
    st.markdown("### 🟢 Informasi Lapangan & Jadwal Main")
    
    c1, c2 = st.columns(2)
    with c1:
        st.info("**Nama Lapangan**\n\nCourt 1 (INDOOR)")
        st.info("**Jam Slot Bermain**\n\n09:00 - 12:00 WIB (3 Jam)")
    with c2:
        st.info("**Tanggal Main**\n\nMonday, 14 September 2026")
        st.info("**Check-in Status**\n\nBelum Tiba di Venue")

with right_col:
    st.markdown("### 📱 QR Check-in Pass")
    st.success("STATUS: READY")
    st.code("PFAQR-1F683738D78A", language=None)
    st.caption("Tunjukkan kepada resepsionis saat tiba di venue PadelFit Arena.")