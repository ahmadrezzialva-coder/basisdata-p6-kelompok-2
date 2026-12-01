--
-- PostgreSQL database dump
--

\restrict ebzeJYyetCYY3i8XrjmEeaDVALfctSnYJMvzH7J0DrlDaC3VWfYm0i27aA4pelZ

-- Dumped from database version 18.6
-- Dumped by pg_dump version 18.6

-- Started on 2026-12-01 20:36:40

SET statement_timeout = 0;
SET lock_timeout = 0;
SET idle_in_transaction_session_timeout = 0;
SET transaction_timeout = 0;
SET client_encoding = 'UTF8';
SET standard_conforming_strings = on;
SELECT pg_catalog.set_config('search_path', '', false);
SET check_function_bodies = false;
SET xmloption = content;
SET client_min_messages = warning;
SET row_security = off;

--
-- TOC entry 5 (class 2615 OID 24963)
-- Name: public; Type: SCHEMA; Schema: -; Owner: -
--

-- *not* creating schema, since initdb creates it


--
-- TOC entry 5178 (class 0 OID 0)
-- Dependencies: 5
-- Name: SCHEMA public; Type: COMMENT; Schema: -; Owner: -
--

COMMENT ON SCHEMA public IS '';


--
-- TOC entry 240 (class 1255 OID 25725)
-- Name: fn_catat_riwayat_harga(); Type: FUNCTION; Schema: public; Owner: -
--

CREATE FUNCTION public.fn_catat_riwayat_harga() RETURNS trigger
    LANGUAGE plpgsql
    AS $$
BEGIN
    IF NEW.harga_jual <> OLD.harga_jual THEN
        INSERT INTO Riwayat_Harga (id_menu, harga_lama, harga_baru, tgl_ubah)
        VALUES (OLD.id_menu, OLD.harga_jual, NEW.harga_jual, CURRENT_TIMESTAMP);
    END IF;
    RETURN NEW;
END;
$$;


--
-- TOC entry 241 (class 1255 OID 25727)
-- Name: fn_cek_stok_menu(); Type: FUNCTION; Schema: public; Owner: -
--

CREATE FUNCTION public.fn_cek_stok_menu() RETURNS trigger
    LANGUAGE plpgsql
    AS $$
BEGIN
    IF NEW.stok_porsi = 0 THEN
        NEW.status_tersedia := 'Tidak Tersedia';
    ELSIF NEW.stok_porsi > 0 AND OLD.stok_porsi = 0 THEN
        NEW.status_tersedia := 'Tersedia';
    END IF;
    RETURN NEW;
END;
$$;


SET default_tablespace = '';

SET default_table_access_method = heap;

--
-- TOC entry 224 (class 1259 OID 25540)
-- Name: bahan_baku; Type: TABLE; Schema: public; Owner: -
--

CREATE TABLE public.bahan_baku (
    id_bahan integer NOT NULL,
    nama_bahan character varying(50) NOT NULL,
    stok_tersedia numeric(10,2) DEFAULT 0 NOT NULL,
    satuan character varying(10) NOT NULL,
    stok_min numeric(10,2) DEFAULT 0 NOT NULL,
    CONSTRAINT ck_bahan_min CHECK ((stok_min >= (0)::numeric)),
    CONSTRAINT ck_bahan_satuan CHECK (((satuan)::text = ANY ((ARRAY['gram'::character varying, 'ml'::character varying, 'pcs'::character varying])::text[]))),
    CONSTRAINT ck_bahan_stok CHECK ((stok_tersedia >= (0)::numeric))
);


--
-- TOC entry 223 (class 1259 OID 25539)
-- Name: bahan_baku_id_bahan_seq; Type: SEQUENCE; Schema: public; Owner: -
--

CREATE SEQUENCE public.bahan_baku_id_bahan_seq
    AS integer
    START WITH 1
    INCREMENT BY 1
    NO MINVALUE
    NO MAXVALUE
    CACHE 1;


--
-- TOC entry 5179 (class 0 OID 0)
-- Dependencies: 223
-- Name: bahan_baku_id_bahan_seq; Type: SEQUENCE OWNED BY; Schema: public; Owner: -
--

ALTER SEQUENCE public.bahan_baku_id_bahan_seq OWNED BY public.bahan_baku.id_bahan;


--
-- TOC entry 237 (class 1259 OID 25679)
-- Name: detail_penjualan; Type: TABLE; Schema: public; Owner: -
--

CREATE TABLE public.detail_penjualan (
    id_penjualan integer NOT NULL,
    id_menu integer NOT NULL,
    jumlah_porsi integer NOT NULL,
    subtotal integer NOT NULL,
    request_pedas smallint,
    request_suhu character varying(10),
    CONSTRAINT ck_detail_porsi CHECK ((jumlah_porsi > 0)),
    CONSTRAINT ck_detail_sub CHECK ((subtotal >= 0)),
    CONSTRAINT detail_penjualan_request_pedas_check CHECK (((request_pedas >= 0) AND (request_pedas <= 5))),
    CONSTRAINT detail_penjualan_request_suhu_check CHECK (((request_suhu)::text = ANY ((ARRAY['Es'::character varying, 'Panas'::character varying])::text[])))
);


--
-- TOC entry 220 (class 1259 OID 25494)
-- Name: menu; Type: TABLE; Schema: public; Owner: -
--

CREATE TABLE public.menu (
    id_menu integer NOT NULL,
    nama_menu character varying(50) NOT NULL,
    harga_jual integer NOT NULL,
    deskripsi character varying(150),
    stok_porsi integer DEFAULT 0 NOT NULL,
    status_tersedia character varying(20) DEFAULT 'Tersedia'::character varying NOT NULL,
    CONSTRAINT ck_menu_harga CHECK ((harga_jual > 0)),
    CONSTRAINT ck_menu_status CHECK (((status_tersedia)::text = ANY ((ARRAY['Tersedia'::character varying, 'Tidak Tersedia'::character varying])::text[]))),
    CONSTRAINT ck_menu_stok CHECK ((stok_porsi >= 0))
);


--
-- TOC entry 219 (class 1259 OID 25493)
-- Name: menu_id_menu_seq; Type: SEQUENCE; Schema: public; Owner: -
--

CREATE SEQUENCE public.menu_id_menu_seq
    AS integer
    START WITH 1
    INCREMENT BY 1
    NO MINVALUE
    NO MAXVALUE
    CACHE 1;


--
-- TOC entry 5180 (class 0 OID 0)
-- Dependencies: 219
-- Name: menu_id_menu_seq; Type: SEQUENCE OWNED BY; Schema: public; Owner: -
--

ALTER SEQUENCE public.menu_id_menu_seq OWNED BY public.menu.id_menu;


--
-- TOC entry 228 (class 1259 OID 25583)
-- Name: pelanggan; Type: TABLE; Schema: public; Owner: -
--

CREATE TABLE public.pelanggan (
    id_pelanggan integer NOT NULL,
    nama_pelanggan character varying(50) NOT NULL,
    no_telepon character varying(15),
    jenis_pelanggan character varying(20) NOT NULL,
    CONSTRAINT ck_pelanggan_jenis CHECK (((jenis_pelanggan)::text = ANY ((ARRAY['Langsung'::character varying, 'WhatsApp'::character varying])::text[])))
);


--
-- TOC entry 227 (class 1259 OID 25582)
-- Name: pelanggan_id_pelanggan_seq; Type: SEQUENCE; Schema: public; Owner: -
--

CREATE SEQUENCE public.pelanggan_id_pelanggan_seq
    AS integer
    START WITH 1
    INCREMENT BY 1
    NO MINVALUE
    NO MAXVALUE
    CACHE 1;


--
-- TOC entry 5181 (class 0 OID 0)
-- Dependencies: 227
-- Name: pelanggan_id_pelanggan_seq; Type: SEQUENCE OWNED BY; Schema: public; Owner: -
--

ALTER SEQUENCE public.pelanggan_id_pelanggan_seq OWNED BY public.pelanggan.id_pelanggan;


--
-- TOC entry 232 (class 1259 OID 25618)
-- Name: pemasok; Type: TABLE; Schema: public; Owner: -
--

CREATE TABLE public.pemasok (
    id_pemasok integer NOT NULL,
    nama_pemasok character varying(50) NOT NULL,
    kontak_person character varying(50),
    no_telepon character varying(15),
    alamat character varying(100)
);


--
-- TOC entry 231 (class 1259 OID 25617)
-- Name: pemasok_id_pemasok_seq; Type: SEQUENCE; Schema: public; Owner: -
--

CREATE SEQUENCE public.pemasok_id_pemasok_seq
    AS integer
    START WITH 1
    INCREMENT BY 1
    NO MINVALUE
    NO MAXVALUE
    CACHE 1;


--
-- TOC entry 5182 (class 0 OID 0)
-- Dependencies: 231
-- Name: pemasok_id_pemasok_seq; Type: SEQUENCE OWNED BY; Schema: public; Owner: -
--

ALTER SEQUENCE public.pemasok_id_pemasok_seq OWNED BY public.pemasok.id_pemasok;


--
-- TOC entry 229 (class 1259 OID 25593)
-- Name: pembeli_langsung; Type: TABLE; Schema: public; Owner: -
--

CREATE TABLE public.pembeli_langsung (
    id_pelanggan integer NOT NULL,
    no_pesanan character varying(10) NOT NULL
);


--
-- TOC entry 230 (class 1259 OID 25605)
-- Name: pembeli_wa; Type: TABLE; Schema: public; Owner: -
--

CREATE TABLE public.pembeli_wa (
    id_pelanggan integer NOT NULL,
    alamat character varying(100) NOT NULL
);


--
-- TOC entry 221 (class 1259 OID 25512)
-- Name: produk_makanan; Type: TABLE; Schema: public; Owner: -
--

CREATE TABLE public.produk_makanan (
    id_menu integer NOT NULL,
    tingkat_pedas smallint DEFAULT 0 NOT NULL,
    CONSTRAINT ck_makanan_pedas CHECK (((tingkat_pedas >= 0) AND (tingkat_pedas <= 5)))
);


--
-- TOC entry 222 (class 1259 OID 25526)
-- Name: produk_minuman; Type: TABLE; Schema: public; Owner: -
--

CREATE TABLE public.produk_minuman (
    id_menu integer NOT NULL,
    tipe_suhu character varying(10) NOT NULL,
    CONSTRAINT ck_minuman_suhu CHECK (((tipe_suhu)::text = ANY ((ARRAY['Es'::character varying, 'Panas'::character varying])::text[])))
);


--
-- TOC entry 226 (class 1259 OID 25559)
-- Name: resep; Type: TABLE; Schema: public; Owner: -
--

CREATE TABLE public.resep (
    id_resep integer NOT NULL,
    id_menu integer NOT NULL,
    id_bahan integer NOT NULL,
    jumlah_dibutuhkan numeric(10,2) NOT NULL,
    CONSTRAINT ck_resep_jumlah CHECK ((jumlah_dibutuhkan > (0)::numeric))
);


--
-- TOC entry 225 (class 1259 OID 25558)
-- Name: resep_id_resep_seq; Type: SEQUENCE; Schema: public; Owner: -
--

CREATE SEQUENCE public.resep_id_resep_seq
    AS integer
    START WITH 1
    INCREMENT BY 1
    NO MINVALUE
    NO MAXVALUE
    CACHE 1;


--
-- TOC entry 5183 (class 0 OID 0)
-- Dependencies: 225
-- Name: resep_id_resep_seq; Type: SEQUENCE OWNED BY; Schema: public; Owner: -
--

ALTER SEQUENCE public.resep_id_resep_seq OWNED BY public.resep.id_resep;


--
-- TOC entry 239 (class 1259 OID 25701)
-- Name: riwayat_harga; Type: TABLE; Schema: public; Owner: -
--

CREATE TABLE public.riwayat_harga (
    id_riwayat integer NOT NULL,
    id_menu integer NOT NULL,
    harga_lama integer NOT NULL,
    harga_baru integer NOT NULL,
    tgl_ubah timestamp without time zone DEFAULT CURRENT_TIMESTAMP NOT NULL,
    CONSTRAINT ck_riwayat_harga CHECK (((harga_lama > 0) AND (harga_baru > 0)))
);


--
-- TOC entry 238 (class 1259 OID 25700)
-- Name: riwayat_harga_id_riwayat_seq; Type: SEQUENCE; Schema: public; Owner: -
--

CREATE SEQUENCE public.riwayat_harga_id_riwayat_seq
    AS integer
    START WITH 1
    INCREMENT BY 1
    NO MINVALUE
    NO MAXVALUE
    CACHE 1;


--
-- TOC entry 5184 (class 0 OID 0)
-- Dependencies: 238
-- Name: riwayat_harga_id_riwayat_seq; Type: SEQUENCE OWNED BY; Schema: public; Owner: -
--

ALTER SEQUENCE public.riwayat_harga_id_riwayat_seq OWNED BY public.riwayat_harga.id_riwayat;


--
-- TOC entry 234 (class 1259 OID 25627)
-- Name: transaksi_pembelian; Type: TABLE; Schema: public; Owner: -
--

CREATE TABLE public.transaksi_pembelian (
    id_pembelian integer NOT NULL,
    tgl_pembelian date NOT NULL,
    id_pemasok integer NOT NULL,
    id_bahan integer NOT NULL,
    jumlah_dibeli numeric(10,2) NOT NULL,
    total_biaya integer NOT NULL,
    CONSTRAINT ck_beli_jumlah CHECK ((jumlah_dibeli > (0)::numeric)),
    CONSTRAINT ck_beli_total CHECK ((total_biaya >= 0))
);


--
-- TOC entry 233 (class 1259 OID 25626)
-- Name: transaksi_pembelian_id_pembelian_seq; Type: SEQUENCE; Schema: public; Owner: -
--

CREATE SEQUENCE public.transaksi_pembelian_id_pembelian_seq
    AS integer
    START WITH 1
    INCREMENT BY 1
    NO MINVALUE
    NO MAXVALUE
    CACHE 1;


--
-- TOC entry 5185 (class 0 OID 0)
-- Dependencies: 233
-- Name: transaksi_pembelian_id_pembelian_seq; Type: SEQUENCE OWNED BY; Schema: public; Owner: -
--

ALTER SEQUENCE public.transaksi_pembelian_id_pembelian_seq OWNED BY public.transaksi_pembelian.id_pembelian;


--
-- TOC entry 236 (class 1259 OID 25652)
-- Name: transaksi_penjualan; Type: TABLE; Schema: public; Owner: -
--

CREATE TABLE public.transaksi_penjualan (
    id_penjualan integer NOT NULL,
    tgl_penjualan timestamp without time zone DEFAULT CURRENT_TIMESTAMP NOT NULL,
    id_pelanggan integer NOT NULL,
    total_bayar integer DEFAULT 0 NOT NULL,
    metode_pembayaran character varying(10) NOT NULL,
    no_ref_qris character varying(30),
    status_pembayaran character varying(20) DEFAULT 'Belum Lunas'::character varying NOT NULL,
    status_pesanan character varying(20) DEFAULT 'Diproses'::character varying NOT NULL,
    CONSTRAINT ck_jual_metode CHECK (((metode_pembayaran)::text = ANY ((ARRAY['Tunai'::character varying, 'QRIS'::character varying])::text[]))),
    CONSTRAINT ck_jual_selesai CHECK ((((status_pesanan)::text <> 'Selesai'::text) OR ((status_pembayaran)::text = 'Lunas'::text))),
    CONSTRAINT ck_jual_status_bayar CHECK (((status_pembayaran)::text = ANY ((ARRAY['Belum Lunas'::character varying, 'Lunas'::character varying])::text[]))),
    CONSTRAINT ck_jual_status_pesan CHECK (((status_pesanan)::text = ANY ((ARRAY['Diproses'::character varying, 'Selesai'::character varying, 'Batal'::character varying])::text[]))),
    CONSTRAINT ck_jual_total CHECK ((total_bayar >= 0))
);


--
-- TOC entry 235 (class 1259 OID 25651)
-- Name: transaksi_penjualan_id_penjualan_seq; Type: SEQUENCE; Schema: public; Owner: -
--

CREATE SEQUENCE public.transaksi_penjualan_id_penjualan_seq
    AS integer
    START WITH 1
    INCREMENT BY 1
    NO MINVALUE
    NO MAXVALUE
    CACHE 1;


--
-- TOC entry 5186 (class 0 OID 0)
-- Dependencies: 235
-- Name: transaksi_penjualan_id_penjualan_seq; Type: SEQUENCE OWNED BY; Schema: public; Owner: -
--

ALTER SEQUENCE public.transaksi_penjualan_id_penjualan_seq OWNED BY public.transaksi_penjualan.id_penjualan;


--
-- TOC entry 4917 (class 2604 OID 25543)
-- Name: bahan_baku id_bahan; Type: DEFAULT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.bahan_baku ALTER COLUMN id_bahan SET DEFAULT nextval('public.bahan_baku_id_bahan_seq'::regclass);


--
-- TOC entry 4913 (class 2604 OID 25497)
-- Name: menu id_menu; Type: DEFAULT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.menu ALTER COLUMN id_menu SET DEFAULT nextval('public.menu_id_menu_seq'::regclass);


--
-- TOC entry 4921 (class 2604 OID 25586)
-- Name: pelanggan id_pelanggan; Type: DEFAULT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.pelanggan ALTER COLUMN id_pelanggan SET DEFAULT nextval('public.pelanggan_id_pelanggan_seq'::regclass);


--
-- TOC entry 4922 (class 2604 OID 25621)
-- Name: pemasok id_pemasok; Type: DEFAULT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.pemasok ALTER COLUMN id_pemasok SET DEFAULT nextval('public.pemasok_id_pemasok_seq'::regclass);


--
-- TOC entry 4920 (class 2604 OID 25562)
-- Name: resep id_resep; Type: DEFAULT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.resep ALTER COLUMN id_resep SET DEFAULT nextval('public.resep_id_resep_seq'::regclass);


--
-- TOC entry 4929 (class 2604 OID 25704)
-- Name: riwayat_harga id_riwayat; Type: DEFAULT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.riwayat_harga ALTER COLUMN id_riwayat SET DEFAULT nextval('public.riwayat_harga_id_riwayat_seq'::regclass);


--
-- TOC entry 4923 (class 2604 OID 25630)
-- Name: transaksi_pembelian id_pembelian; Type: DEFAULT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.transaksi_pembelian ALTER COLUMN id_pembelian SET DEFAULT nextval('public.transaksi_pembelian_id_pembelian_seq'::regclass);


--
-- TOC entry 4924 (class 2604 OID 25655)
-- Name: transaksi_penjualan id_penjualan; Type: DEFAULT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.transaksi_penjualan ALTER COLUMN id_penjualan SET DEFAULT nextval('public.transaksi_penjualan_id_penjualan_seq'::regclass);


--
-- TOC entry 5157 (class 0 OID 25540)
-- Dependencies: 224
-- Data for Name: bahan_baku; Type: TABLE DATA; Schema: public; Owner: -
--

INSERT INTO public.bahan_baku VALUES (1, 'Beras', 5000.00, 'ml', 2000.00);
INSERT INTO public.bahan_baku VALUES (3, 'Minyak Goreng', 2000.00, 'gram', 1000.00);
INSERT INTO public.bahan_baku VALUES (4, 'Kacang Tanah', 1500.00, 'gram', 500.00);
INSERT INTO public.bahan_baku VALUES (5, 'Gula Merah', 1000.00, 'gram', 500.00);
INSERT INTO public.bahan_baku VALUES (6, 'Kerupuk', 750.00, 'gram', 250.00);
INSERT INTO public.bahan_baku VALUES (7, 'Gula Pasir', 500.00, 'gram', 250.00);
INSERT INTO public.bahan_baku VALUES (8, 'Bihun Jagung', 4.00, 'pcs', 2.00);
INSERT INTO public.bahan_baku VALUES (9, 'Mie Indomie Rebus', 6.00, 'pcs', 3.00);
INSERT INTO public.bahan_baku VALUES (10, 'Mie Goreng', 4.00, 'pcs', 2.00);
INSERT INTO public.bahan_baku VALUES (12, 'Bawang Merah', 500.00, 'gram', 250.00);
INSERT INTO public.bahan_baku VALUES (13, 'Bawang Putih', 300.00, 'gram', 250.00);
INSERT INTO public.bahan_baku VALUES (14, 'Daun Bawang', 250.00, 'gram', 100.00);
INSERT INTO public.bahan_baku VALUES (15, 'Penyedap Rasa Masako', 12.00, 'pcs', 6.00);
INSERT INTO public.bahan_baku VALUES (16, 'Penyedap Rasa Royco', 10.00, 'pcs', 4.00);
INSERT INTO public.bahan_baku VALUES (17, 'MSG Sasa', 6.00, 'pcs', 2.00);
INSERT INTO public.bahan_baku VALUES (18, 'Garam', 3.00, 'pcs', 1.00);
INSERT INTO public.bahan_baku VALUES (19, 'Kecap', 3.00, 'pcs', 1.00);
INSERT INTO public.bahan_baku VALUES (20, 'Santan Kara', 2.00, 'pcs', 2.00);
INSERT INTO public.bahan_baku VALUES (21, 'Cuka', 2.00, 'pcs', 1.00);
INSERT INTO public.bahan_baku VALUES (22, 'Kunyit Bubuk', 2.00, 'pcs', 1.00);
INSERT INTO public.bahan_baku VALUES (23, 'Ketumbar', 2.00, 'pcs', 1.00);
INSERT INTO public.bahan_baku VALUES (24, 'Timun', 1500.00, 'gram', 500.00);
INSERT INTO public.bahan_baku VALUES (25, 'Wortel', 1000.00, 'gram', 500.00);
INSERT INTO public.bahan_baku VALUES (26, 'Pisang', 2000.00, 'gram', 1000.00);
INSERT INTO public.bahan_baku VALUES (27, 'Tauge', 750.00, 'gram', 500.00);
INSERT INTO public.bahan_baku VALUES (28, 'Kol', 1000.00, 'gram', 500.00);
INSERT INTO public.bahan_baku VALUES (29, 'Labu Siam', 1000.00, 'gram', 500.00);
INSERT INTO public.bahan_baku VALUES (30, 'Jambu', 1000.00, 'gram', 500.00);
INSERT INTO public.bahan_baku VALUES (31, 'Bengkuang', 1000.00, 'gram', 500.00);
INSERT INTO public.bahan_baku VALUES (32, 'Telur', 500.00, 'gram', 250.00);
INSERT INTO public.bahan_baku VALUES (33, 'Ubi', 1000.00, 'gram', 500.00);
INSERT INTO public.bahan_baku VALUES (35, 'Kedongdong', 1000.00, 'gram', 500.00);
INSERT INTO public.bahan_baku VALUES (36, 'Mangga', 1000.00, 'gram', 500.00);
INSERT INTO public.bahan_baku VALUES (37, 'Tahu Kuning', 20.00, 'pcs', 10.00);
INSERT INTO public.bahan_baku VALUES (38, 'Kangkung', 4.00, 'pcs', 2.00);
INSERT INTO public.bahan_baku VALUES (39, 'Kacang Panjang', 3.00, 'pcs', 2.00);
INSERT INTO public.bahan_baku VALUES (40, 'Daun Kemangi', 3.00, 'pcs', 2.00);
INSERT INTO public.bahan_baku VALUES (41, 'Tahu Pong', 4.00, 'pcs', 2.00);
INSERT INTO public.bahan_baku VALUES (42, 'Jagung', 4.00, 'pcs', 2.00);
INSERT INTO public.bahan_baku VALUES (43, 'Oncom', 3.00, 'pcs', 2.00);
INSERT INTO public.bahan_baku VALUES (44, 'Tempe', 2.00, 'pcs', 1.00);
INSERT INTO public.bahan_baku VALUES (45, 'Tahu Coklat', 3.00, 'pcs', 1.00);
INSERT INTO public.bahan_baku VALUES (47, 'Kopi', 25.00, 'pcs', 10.00);
INSERT INTO public.bahan_baku VALUES (48, 'Minuman Kemasan', 5.00, 'pcs', 2.00);
INSERT INTO public.bahan_baku VALUES (2, 'Tepung Terigu', 3100.00, 'gram', 1000.00);
INSERT INTO public.bahan_baku VALUES (34, 'Terong', 1000.00, 'gram', 500.00);
INSERT INTO public.bahan_baku VALUES (50, 'Bawang Goreng', 1100.00, 'gram', 250.00);
INSERT INTO public.bahan_baku VALUES (11, 'Cabai', 2400.00, 'gram', 250.00);


--
-- TOC entry 5170 (class 0 OID 25679)
-- Dependencies: 237
-- Data for Name: detail_penjualan; Type: TABLE DATA; Schema: public; Owner: -
--

INSERT INTO public.detail_penjualan VALUES (2, 4, 2, 20000, NULL, NULL);
INSERT INTO public.detail_penjualan VALUES (2, 9, 1, 6000, NULL, NULL);
INSERT INTO public.detail_penjualan VALUES (3, 5, 1, 10000, NULL, NULL);
INSERT INTO public.detail_penjualan VALUES (3, 10, 1, 5000, NULL, NULL);
INSERT INTO public.detail_penjualan VALUES (4, 8, 1, 3000, NULL, NULL);
INSERT INTO public.detail_penjualan VALUES (4, 1, 1, 5000, NULL, NULL);
INSERT INTO public.detail_penjualan VALUES (5, 5, 1, 10000, NULL, NULL);
INSERT INTO public.detail_penjualan VALUES (6, 3, 1, 10000, NULL, NULL);
INSERT INTO public.detail_penjualan VALUES (7, 8, 1, 3000, NULL, NULL);
INSERT INTO public.detail_penjualan VALUES (8, 1, 1, 5000, NULL, NULL);
INSERT INTO public.detail_penjualan VALUES (9, 12, 1, 2000, NULL, 'Es');
INSERT INTO public.detail_penjualan VALUES (10, 8, 1, 3000, NULL, 'Panas');


--
-- TOC entry 5153 (class 0 OID 25494)
-- Dependencies: 220
-- Data for Name: menu; Type: TABLE DATA; Schema: public; Owner: -
--

INSERT INTO public.menu VALUES (1, 'Nasi Uduk', 5000, 'Nasi uduk gurih santan dengan taburan bawang goreng', 40, 'Tersedia');
INSERT INTO public.menu VALUES (2, 'Gorengan', 1000, 'Bakwan, tahu isi, atau tempe goreng hangat', 60, 'Tersedia');
INSERT INTO public.menu VALUES (3, 'Lontong Bumbu', 10000, 'Lontong lembut siram bumbu kacang gurih', 20, 'Tersedia');
INSERT INTO public.menu VALUES (4, 'Lontong Sayur', 10000, 'Lontong dengan sayur labu siam santan dan kerupuk', 20, 'Tersedia');
INSERT INTO public.menu VALUES (5, 'Gado-Gado', 10000, 'Sayuran rebus segar, tahu, tempe, dan lontong siram bumbu kacang', 15, 'Tersedia');
INSERT INTO public.menu VALUES (7, 'Es Teh', 5000, 'Teh manis seduh segar dengan es batu', 50, 'Tersedia');
INSERT INTO public.menu VALUES (9, 'Es Kopi', 6000, 'Kopi susu/hitam dingin dengan es batu', 30, 'Tersedia');
INSERT INTO public.menu VALUES (10, 'Kopi Panas', 5000, 'Kopi hitam seduh air mendidih', 30, 'Tersedia');
INSERT INTO public.menu VALUES (12, 'Air Putih', 2000, 'Air putih dengan es batu', 100, 'Tersedia');
INSERT INTO public.menu VALUES (8, 'Teh Tawar', 3000, 'Teh melati hangat atau dingin tanpa gula', 39, 'Tersedia');
INSERT INTO public.menu VALUES (6, 'Karedok', 10000, 'Sayuran mentah segar dengan bumbu kacang kencur khas', 1, 'Tersedia');


--
-- TOC entry 5161 (class 0 OID 25583)
-- Dependencies: 228
-- Data for Name: pelanggan; Type: TABLE DATA; Schema: public; Owner: -
--

INSERT INTO public.pelanggan VALUES (1, 'Budi Santoso', '081234567890', 'Langsung');
INSERT INTO public.pelanggan VALUES (2, 'Siti Aminah', '089876543210', 'WhatsApp');
INSERT INTO public.pelanggan VALUES (3, 'Andi Wijaya', NULL, 'Langsung');
INSERT INTO public.pelanggan VALUES (4, 'ainul', '089997886', 'WhatsApp');
INSERT INTO public.pelanggan VALUES (5, 'yesa', '0895673847349', 'Langsung');
INSERT INTO public.pelanggan VALUES (6, 'Asep', '09849494949', 'Langsung');
INSERT INTO public.pelanggan VALUES (7, 'Aku', '09844556663', 'WhatsApp');
INSERT INTO public.pelanggan VALUES (8, 'Arsa', '08999567432', 'WhatsApp');
INSERT INTO public.pelanggan VALUES (9, 'asuh', '0895673847349', 'WhatsApp');
INSERT INTO public.pelanggan VALUES (10, 'Arsa', '0895673847349', 'WhatsApp');
INSERT INTO public.pelanggan VALUES (11, 'Arsa', '0895673847349', 'WhatsApp');


--
-- TOC entry 5165 (class 0 OID 25618)
-- Dependencies: 232
-- Data for Name: pemasok; Type: TABLE DATA; Schema: public; Owner: -
--

INSERT INTO public.pemasok VALUES (1, 'Toko Sembako Makmur', 'Pak Joko', '08111222333', 'Pasar Dramaga Blok A');
INSERT INTO public.pemasok VALUES (2, 'Agen Sayur & Bumbu Segar', 'Bu Ningsih', '08555666777', 'Kios Pasar Tradisional');
INSERT INTO public.pemasok VALUES (3, 'Telur 212 Dramaguy', 'Agung', '08675643221', 'Jl. Kenangan');


--
-- TOC entry 5162 (class 0 OID 25593)
-- Dependencies: 229
-- Data for Name: pembeli_langsung; Type: TABLE DATA; Schema: public; Owner: -
--

INSERT INTO public.pembeli_langsung VALUES (1, 'A-01');
INSERT INTO public.pembeli_langsung VALUES (3, 'A-02');
INSERT INTO public.pembeli_langsung VALUES (5, '4');
INSERT INTO public.pembeli_langsung VALUES (6, '7');


--
-- TOC entry 5163 (class 0 OID 25605)
-- Dependencies: 230
-- Data for Name: pembeli_wa; Type: TABLE DATA; Schema: public; Owner: -
--

INSERT INTO public.pembeli_wa VALUES (2, 'Jl. Mawar No. 15, Babakan Dramaga');
INSERT INTO public.pembeli_wa VALUES (4, 'cangku');
INSERT INTO public.pembeli_wa VALUES (7, 'Jl. Kenangan');
INSERT INTO public.pembeli_wa VALUES (8, 'Jl. Semangkuy');
INSERT INTO public.pembeli_wa VALUES (9, 'cangku');
INSERT INTO public.pembeli_wa VALUES (10, 'Jl. Semangkuy');
INSERT INTO public.pembeli_wa VALUES (11, 'Jl. Semangkuy');


--
-- TOC entry 5154 (class 0 OID 25512)
-- Dependencies: 221
-- Data for Name: produk_makanan; Type: TABLE DATA; Schema: public; Owner: -
--

INSERT INTO public.produk_makanan VALUES (1, 0);
INSERT INTO public.produk_makanan VALUES (2, 0);
INSERT INTO public.produk_makanan VALUES (3, 2);
INSERT INTO public.produk_makanan VALUES (4, 2);
INSERT INTO public.produk_makanan VALUES (5, 3);
INSERT INTO public.produk_makanan VALUES (6, 3);


--
-- TOC entry 5155 (class 0 OID 25526)
-- Dependencies: 222
-- Data for Name: produk_minuman; Type: TABLE DATA; Schema: public; Owner: -
--

INSERT INTO public.produk_minuman VALUES (7, 'Es');
INSERT INTO public.produk_minuman VALUES (8, 'Panas');
INSERT INTO public.produk_minuman VALUES (9, 'Es');
INSERT INTO public.produk_minuman VALUES (10, 'Panas');
INSERT INTO public.produk_minuman VALUES (12, 'Es');


--
-- TOC entry 5159 (class 0 OID 25559)
-- Dependencies: 226
-- Data for Name: resep; Type: TABLE DATA; Schema: public; Owner: -
--

INSERT INTO public.resep VALUES (1, 1, 1, 150.00);
INSERT INTO public.resep VALUES (2, 1, 20, 1.00);
INSERT INTO public.resep VALUES (3, 2, 2, 50.00);
INSERT INTO public.resep VALUES (4, 2, 3, 30.00);
INSERT INTO public.resep VALUES (5, 3, 4, 40.00);
INSERT INTO public.resep VALUES (6, 4, 29, 80.00);
INSERT INTO public.resep VALUES (7, 5, 4, 50.00);
INSERT INTO public.resep VALUES (8, 6, 4, 50.00);
INSERT INTO public.resep VALUES (9, 7, 7, 15.00);
INSERT INTO public.resep VALUES (10, 9, 47, 1.00);
INSERT INTO public.resep VALUES (11, 10, 47, 1.00);


--
-- TOC entry 5172 (class 0 OID 25701)
-- Dependencies: 239
-- Data for Name: riwayat_harga; Type: TABLE DATA; Schema: public; Owner: -
--



--
-- TOC entry 5167 (class 0 OID 25627)
-- Dependencies: 234
-- Data for Name: transaksi_pembelian; Type: TABLE DATA; Schema: public; Owner: -
--

INSERT INTO public.transaksi_pembelian VALUES (1, '2026-11-25', 1, 1, 10000.00, 120000);
INSERT INTO public.transaksi_pembelian VALUES (2, '2026-11-26', 1, 3, 5000.00, 85000);
INSERT INTO public.transaksi_pembelian VALUES (3, '2026-11-26', 2, 4, 3000.00, 84000);
INSERT INTO public.transaksi_pembelian VALUES (4, '2026-11-28', 3, 2, 600.00, 12000);
INSERT INTO public.transaksi_pembelian VALUES (6, '2026-11-28', 3, 50, 100.00, 5000);
INSERT INTO public.transaksi_pembelian VALUES (7, '2026-11-28', 2, 11, 2000.00, 40000);


--
-- TOC entry 5169 (class 0 OID 25652)
-- Dependencies: 236
-- Data for Name: transaksi_penjualan; Type: TABLE DATA; Schema: public; Owner: -
--

INSERT INTO public.transaksi_penjualan VALUES (2, '2026-11-27 07:30:00', 2, 26000, 'QRIS', NULL, 'Lunas', 'Selesai');
INSERT INTO public.transaksi_penjualan VALUES (4, '2026-11-27 08:57:40.520897', 4, 8000, 'Tunai', NULL, 'Lunas', 'Selesai');
INSERT INTO public.transaksi_penjualan VALUES (5, '2026-11-27 15:35:48.827353', 5, 10000, 'Tunai', NULL, 'Lunas', 'Diproses');
INSERT INTO public.transaksi_penjualan VALUES (3, '2026-11-27 07:45:00', 3, 15000, 'Tunai', NULL, 'Lunas', 'Diproses');
INSERT INTO public.transaksi_penjualan VALUES (7, '2026-11-28 09:42:25.685365', 4, 3000, 'Tunai', NULL, 'Lunas', 'Selesai');
INSERT INTO public.transaksi_penjualan VALUES (6, '2026-11-27 19:16:22.807932', 6, 10000, 'Tunai', NULL, 'Lunas', 'Selesai');
INSERT INTO public.transaksi_penjualan VALUES (8, '2026-11-28 18:12:29.690171', 7, 5000, 'Tunai', NULL, 'Lunas', 'Diproses');
INSERT INTO public.transaksi_penjualan VALUES (9, '2026-11-28 18:47:42.684705', 7, 2000, 'Tunai', NULL, 'Lunas', 'Selesai');
INSERT INTO public.transaksi_penjualan VALUES (10, '2026-11-28 19:01:51.899268', 3, 3000, 'Tunai', NULL, 'Lunas', 'Diproses');


--
-- TOC entry 5187 (class 0 OID 0)
-- Dependencies: 223
-- Name: bahan_baku_id_bahan_seq; Type: SEQUENCE SET; Schema: public; Owner: -
--

SELECT pg_catalog.setval('public.bahan_baku_id_bahan_seq', 50, true);


--
-- TOC entry 5188 (class 0 OID 0)
-- Dependencies: 219
-- Name: menu_id_menu_seq; Type: SEQUENCE SET; Schema: public; Owner: -
--

SELECT pg_catalog.setval('public.menu_id_menu_seq', 12, true);


--
-- TOC entry 5189 (class 0 OID 0)
-- Dependencies: 227
-- Name: pelanggan_id_pelanggan_seq; Type: SEQUENCE SET; Schema: public; Owner: -
--

SELECT pg_catalog.setval('public.pelanggan_id_pelanggan_seq', 11, true);


--
-- TOC entry 5190 (class 0 OID 0)
-- Dependencies: 231
-- Name: pemasok_id_pemasok_seq; Type: SEQUENCE SET; Schema: public; Owner: -
--

SELECT pg_catalog.setval('public.pemasok_id_pemasok_seq', 3, true);


--
-- TOC entry 5191 (class 0 OID 0)
-- Dependencies: 225
-- Name: resep_id_resep_seq; Type: SEQUENCE SET; Schema: public; Owner: -
--

SELECT pg_catalog.setval('public.resep_id_resep_seq', 11, true);


--
-- TOC entry 5192 (class 0 OID 0)
-- Dependencies: 238
-- Name: riwayat_harga_id_riwayat_seq; Type: SEQUENCE SET; Schema: public; Owner: -
--

SELECT pg_catalog.setval('public.riwayat_harga_id_riwayat_seq', 1, true);


--
-- TOC entry 5193 (class 0 OID 0)
-- Dependencies: 233
-- Name: transaksi_pembelian_id_pembelian_seq; Type: SEQUENCE SET; Schema: public; Owner: -
--

SELECT pg_catalog.setval('public.transaksi_pembelian_id_pembelian_seq', 7, true);


--
-- TOC entry 5194 (class 0 OID 0)
-- Dependencies: 235
-- Name: transaksi_penjualan_id_penjualan_seq; Type: SEQUENCE SET; Schema: public; Owner: -
--

SELECT pg_catalog.setval('public.transaksi_penjualan_id_penjualan_seq', 16, true);


--
-- TOC entry 4962 (class 2606 OID 25555)
-- Name: bahan_baku bahan_baku_pkey; Type: CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.bahan_baku
    ADD CONSTRAINT bahan_baku_pkey PRIMARY KEY (id_bahan);


--
-- TOC entry 4987 (class 2606 OID 25689)
-- Name: detail_penjualan detail_penjualan_pkey; Type: CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.detail_penjualan
    ADD CONSTRAINT detail_penjualan_pkey PRIMARY KEY (id_penjualan, id_menu);


--
-- TOC entry 4954 (class 2606 OID 25509)
-- Name: menu menu_pkey; Type: CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.menu
    ADD CONSTRAINT menu_pkey PRIMARY KEY (id_menu);


--
-- TOC entry 4971 (class 2606 OID 25592)
-- Name: pelanggan pelanggan_pkey; Type: CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.pelanggan
    ADD CONSTRAINT pelanggan_pkey PRIMARY KEY (id_pelanggan);


--
-- TOC entry 4977 (class 2606 OID 25625)
-- Name: pemasok pemasok_pkey; Type: CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.pemasok
    ADD CONSTRAINT pemasok_pkey PRIMARY KEY (id_pemasok);


--
-- TOC entry 4973 (class 2606 OID 25599)
-- Name: pembeli_langsung pembeli_langsung_pkey; Type: CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.pembeli_langsung
    ADD CONSTRAINT pembeli_langsung_pkey PRIMARY KEY (id_pelanggan);


--
-- TOC entry 4975 (class 2606 OID 25611)
-- Name: pembeli_wa pembeli_wa_pkey; Type: CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.pembeli_wa
    ADD CONSTRAINT pembeli_wa_pkey PRIMARY KEY (id_pelanggan);


--
-- TOC entry 4958 (class 2606 OID 25520)
-- Name: produk_makanan produk_makanan_pkey; Type: CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.produk_makanan
    ADD CONSTRAINT produk_makanan_pkey PRIMARY KEY (id_menu);


--
-- TOC entry 4960 (class 2606 OID 25533)
-- Name: produk_minuman produk_minuman_pkey; Type: CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.produk_minuman
    ADD CONSTRAINT produk_minuman_pkey PRIMARY KEY (id_menu);


--
-- TOC entry 4966 (class 2606 OID 25569)
-- Name: resep resep_pkey; Type: CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.resep
    ADD CONSTRAINT resep_pkey PRIMARY KEY (id_resep);


--
-- TOC entry 4990 (class 2606 OID 25713)
-- Name: riwayat_harga riwayat_harga_pkey; Type: CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.riwayat_harga
    ADD CONSTRAINT riwayat_harga_pkey PRIMARY KEY (id_riwayat);


--
-- TOC entry 4981 (class 2606 OID 25640)
-- Name: transaksi_pembelian transaksi_pembelian_pkey; Type: CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.transaksi_pembelian
    ADD CONSTRAINT transaksi_pembelian_pkey PRIMARY KEY (id_pembelian);


--
-- TOC entry 4985 (class 2606 OID 25673)
-- Name: transaksi_penjualan transaksi_penjualan_pkey; Type: CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.transaksi_penjualan
    ADD CONSTRAINT transaksi_penjualan_pkey PRIMARY KEY (id_penjualan);


--
-- TOC entry 4964 (class 2606 OID 25557)
-- Name: bahan_baku uq_bahan_nama; Type: CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.bahan_baku
    ADD CONSTRAINT uq_bahan_nama UNIQUE (nama_bahan);


--
-- TOC entry 4956 (class 2606 OID 25511)
-- Name: menu uq_menu_nama; Type: CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.menu
    ADD CONSTRAINT uq_menu_nama UNIQUE (nama_menu);


--
-- TOC entry 4968 (class 2606 OID 25571)
-- Name: resep uq_resep; Type: CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.resep
    ADD CONSTRAINT uq_resep UNIQUE (id_menu, id_bahan);


--
-- TOC entry 4978 (class 1259 OID 25722)
-- Name: idx_beli_pemasok; Type: INDEX; Schema: public; Owner: -
--

CREATE INDEX idx_beli_pemasok ON public.transaksi_pembelian USING btree (id_pemasok);


--
-- TOC entry 4979 (class 1259 OID 25721)
-- Name: idx_beli_tgl; Type: INDEX; Schema: public; Owner: -
--

CREATE INDEX idx_beli_tgl ON public.transaksi_pembelian USING btree (tgl_pembelian);


--
-- TOC entry 4988 (class 1259 OID 25724)
-- Name: idx_detail_menu; Type: INDEX; Schema: public; Owner: -
--

CREATE INDEX idx_detail_menu ON public.detail_penjualan USING btree (id_menu);


--
-- TOC entry 4982 (class 1259 OID 25720)
-- Name: idx_jual_pelanggan; Type: INDEX; Schema: public; Owner: -
--

CREATE INDEX idx_jual_pelanggan ON public.transaksi_penjualan USING btree (id_pelanggan);


--
-- TOC entry 4983 (class 1259 OID 25719)
-- Name: idx_jual_tgl; Type: INDEX; Schema: public; Owner: -
--

CREATE INDEX idx_jual_tgl ON public.transaksi_penjualan USING btree (tgl_penjualan);


--
-- TOC entry 4969 (class 1259 OID 25723)
-- Name: idx_pelanggan_nama; Type: INDEX; Schema: public; Owner: -
--

CREATE INDEX idx_pelanggan_nama ON public.pelanggan USING btree (nama_pelanggan);


--
-- TOC entry 5003 (class 2620 OID 25726)
-- Name: menu trg_riwayat_harga; Type: TRIGGER; Schema: public; Owner: -
--

CREATE TRIGGER trg_riwayat_harga AFTER UPDATE OF harga_jual ON public.menu FOR EACH ROW EXECUTE FUNCTION public.fn_catat_riwayat_harga();


--
-- TOC entry 5004 (class 2620 OID 25728)
-- Name: menu trg_status_stok_menu; Type: TRIGGER; Schema: public; Owner: -
--

CREATE TRIGGER trg_status_stok_menu BEFORE UPDATE OF stok_porsi ON public.menu FOR EACH ROW EXECUTE FUNCTION public.fn_cek_stok_menu();


--
-- TOC entry 4997 (class 2606 OID 25646)
-- Name: transaksi_pembelian fk_beli_bahan; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.transaksi_pembelian
    ADD CONSTRAINT fk_beli_bahan FOREIGN KEY (id_bahan) REFERENCES public.bahan_baku(id_bahan) ON UPDATE CASCADE ON DELETE RESTRICT;


--
-- TOC entry 4998 (class 2606 OID 25641)
-- Name: transaksi_pembelian fk_beli_pemasok; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.transaksi_pembelian
    ADD CONSTRAINT fk_beli_pemasok FOREIGN KEY (id_pemasok) REFERENCES public.pemasok(id_pemasok) ON UPDATE CASCADE ON DELETE RESTRICT;


--
-- TOC entry 5000 (class 2606 OID 25690)
-- Name: detail_penjualan fk_detail_jual; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.detail_penjualan
    ADD CONSTRAINT fk_detail_jual FOREIGN KEY (id_penjualan) REFERENCES public.transaksi_penjualan(id_penjualan) ON UPDATE CASCADE ON DELETE CASCADE;


--
-- TOC entry 5001 (class 2606 OID 25695)
-- Name: detail_penjualan fk_detail_menu; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.detail_penjualan
    ADD CONSTRAINT fk_detail_menu FOREIGN KEY (id_menu) REFERENCES public.menu(id_menu) ON UPDATE CASCADE ON DELETE RESTRICT;


--
-- TOC entry 4999 (class 2606 OID 25674)
-- Name: transaksi_penjualan fk_jual_pelanggan; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.transaksi_penjualan
    ADD CONSTRAINT fk_jual_pelanggan FOREIGN KEY (id_pelanggan) REFERENCES public.pelanggan(id_pelanggan) ON UPDATE CASCADE ON DELETE RESTRICT;


--
-- TOC entry 4995 (class 2606 OID 25600)
-- Name: pembeli_langsung fk_langsung_pelanggan; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.pembeli_langsung
    ADD CONSTRAINT fk_langsung_pelanggan FOREIGN KEY (id_pelanggan) REFERENCES public.pelanggan(id_pelanggan) ON UPDATE CASCADE ON DELETE CASCADE;


--
-- TOC entry 4991 (class 2606 OID 25521)
-- Name: produk_makanan fk_makanan_menu; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.produk_makanan
    ADD CONSTRAINT fk_makanan_menu FOREIGN KEY (id_menu) REFERENCES public.menu(id_menu) ON UPDATE CASCADE ON DELETE CASCADE;


--
-- TOC entry 4992 (class 2606 OID 25534)
-- Name: produk_minuman fk_minuman_menu; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.produk_minuman
    ADD CONSTRAINT fk_minuman_menu FOREIGN KEY (id_menu) REFERENCES public.menu(id_menu) ON UPDATE CASCADE ON DELETE CASCADE;


--
-- TOC entry 4993 (class 2606 OID 25577)
-- Name: resep fk_resep_bahan; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.resep
    ADD CONSTRAINT fk_resep_bahan FOREIGN KEY (id_bahan) REFERENCES public.bahan_baku(id_bahan) ON UPDATE CASCADE ON DELETE RESTRICT;


--
-- TOC entry 4994 (class 2606 OID 25572)
-- Name: resep fk_resep_menu; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.resep
    ADD CONSTRAINT fk_resep_menu FOREIGN KEY (id_menu) REFERENCES public.menu(id_menu) ON UPDATE CASCADE ON DELETE CASCADE;


--
-- TOC entry 5002 (class 2606 OID 25714)
-- Name: riwayat_harga fk_riwayat_menu; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.riwayat_harga
    ADD CONSTRAINT fk_riwayat_menu FOREIGN KEY (id_menu) REFERENCES public.menu(id_menu) ON UPDATE CASCADE ON DELETE CASCADE;


--
-- TOC entry 4996 (class 2606 OID 25612)
-- Name: pembeli_wa fk_wa_pelanggan; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.pembeli_wa
    ADD CONSTRAINT fk_wa_pelanggan FOREIGN KEY (id_pelanggan) REFERENCES public.pelanggan(id_pelanggan) ON UPDATE CASCADE ON DELETE CASCADE;


-- Completed on 2026-12-01 20:36:41

--
-- PostgreSQL database dump complete
--

\unrestrict ebzeJYyetCYY3i8XrjmEeaDVALfctSnYJMvzH7J0DrlDaC3VWfYm0i27aA4pelZ

