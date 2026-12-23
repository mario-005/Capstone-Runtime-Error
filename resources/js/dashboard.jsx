import { useEffect, useMemo, useState, useCallback } from 'react';
import { api, createIdempotencyKey } from './lib/api';

// Ultra-sharp SVG Icon System
const Icons = {
    Dashboard: (props) => (
        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" strokeWidth="2" strokeLinecap="round" strokeLinejoin="round" {...props}>
            <rect width="7" height="9" x="3" y="3" rx="1.5" />
            <rect width="7" height="5" x="14" y="3" rx="1.5" />
            <rect width="7" height="9" x="14" y="12" rx="1.5" />
            <rect width="7" height="5" x="3" y="16" rx="1.5" />
        </svg>
    ),
    Orders: (props) => (
        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" strokeWidth="2" strokeLinecap="round" strokeLinejoin="round" {...props}>
            <circle cx="8" cy="21" r="1" />
            <circle cx="19" cy="21" r="1" />
            <path d="M2.05 2.05h2l2.66 12.42a2 2 0 0 0 2 1.58h9.78a2 2 0 0 0 1.95-1.57l1.65-7.43H5.12" />
        </svg>
    ),
    Kitchen: (props) => (
        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" strokeWidth="2" strokeLinecap="round" strokeLinejoin="round" {...props}>
            <path d="M6 13.87A4 4 0 0 1 7.41 6a5.11 5.11 0 0 1 1.05-1.54 5 5 0 0 1 7.08 0A5.11 5.11 0 0 1 16.59 6 4 4 0 0 1 18 13.87V21H6Z" />
            <line x1="6" x2="18" y1="17" y2="17" />
        </svg>
    ),
    Catering: (props) => (
        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" strokeWidth="2" strokeLinecap="round" strokeLinejoin="round" {...props}>
            <path d="M16 2v4M8 2v4M3 10h18" />
            <rect width="18" height="18" x="3" y="4" rx="2" />
            <path d="m9 16 2 2 4-4" />
        </svg>
    ),
    Inventory: (props) => (
        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" strokeWidth="2" strokeLinecap="round" strokeLinejoin="round" {...props}>
            <path d="m7.5 4.27 9 5.15M21 8a2 2 0 0 0-1-1.73l-7-4a2 2 0 0 0-2 0l-7 4A2 2 0 0 0 3 8v8a2 2 0 0 0 1 1.73l7 4a2 2 0 0 0 2 0l7-4A2 2 0 0 0 21 16Z" />
            <path d="m3.3 7 8.7 5 8.7-5M12 22V12" />
        </svg>
    ),
    Recipes: (props) => (
        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" strokeWidth="2" strokeLinecap="round" strokeLinejoin="round" {...props}>
            <path d="M4 19.5v-15A2.5 2.5 0 0 1 6.5 2H20v20H6.5a2.5 2.5 0 0 1-2.5-2.5Z" />
            <path d="M6 6h10M6 10h10" />
        </svg>
    ),
    Reports: (props) => (
        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" strokeWidth="2" strokeLinecap="round" strokeLinejoin="round" {...props}>
            <line x1="18" x2="18" y1="20" y2="10" />
            <line x1="12" x2="12" y1="20" y2="4" />
            <line x1="6" x2="6" y1="20" y2="14" />
        </svg>
    ),
    Search: (props) => (
        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" strokeWidth="2" strokeLinecap="round" strokeLinejoin="round" {...props}>
            <circle cx="11" cy="11" r="8" />
            <path d="m21 21-4.3-4.3" />
        </svg>
    ),
    Plus: (props) => (
        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" strokeWidth="2" strokeLinecap="round" strokeLinejoin="round" {...props}>
            <path d="M5 12h14M12 5v14" />
        </svg>
    ),
    Check: (props) => (
        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" strokeWidth="2" strokeLinecap="round" strokeLinejoin="round" {...props}>
            <path d="M20 6 9 17l-5-5" />
        </svg>
    ),
    AlertTriangle: (props) => (
        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" strokeWidth="2" strokeLinecap="round" strokeLinejoin="round" {...props}>
            <path d="m21.73 18-8-14a2 2 0 0 0-3.48 0l-8 14A2 2 0 0 0 4 21h16a2 2 0 0 0 1.73-3Z" />
            <line x1="12" x2="12" y1="9" y2="13" />
            <line x1="12" x2="12.01" y1="17" y2="17" />
        </svg>
    ),
    Clock: (props) => (
        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" strokeWidth="2" strokeLinecap="round" strokeLinejoin="round" {...props}>
            <circle cx="12" cy="12" r="10" />
            <polyline points="12 6 12 12 16 14" />
        </svg>
    ),
    TrendingUp: (props) => (
        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" strokeWidth="2" strokeLinecap="round" strokeLinejoin="round" {...props}>
            <polyline points="22 7 13.5 15.5 8.5 10.5 2 17" />
            <polyline points="16 7 22 7 22 13" />
        </svg>
    ),
    Bell: (props) => (
        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" strokeWidth="2" strokeLinecap="round" strokeLinejoin="round" {...props}>
            <path d="M6 8a6 6 0 0 1 12 0c0 7 3 9 3 9H3s3-2 3-9" />
            <path d="M10.3 21a1.94 1.94 0 0 0 3.4 0" />
        </svg>
    ),
    Refresh: (props) => (
        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" strokeWidth="2" strokeLinecap="round" strokeLinejoin="round" {...props}>
            <path d="M21 12a9 9 0 0 0-9-9 9.75 9.75 0 0 0-6.74 2.74L3 8" />
            <path d="M3 3v5h5" />
            <path d="M3 12a9 9 0 0 0 9 9 9.75 9.75 0 0 0 6.74-2.74L21 16" />
            <path d="M16 21h5v-5" />
        </svg>
    ),
    User: (props) => (
        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" strokeWidth="2" strokeLinecap="round" strokeLinejoin="round" {...props}>
            <path d="M19 21v-2a4 4 0 0 0-4-4H9a4 4 0 0 0-4 4v2" />
            <circle cx="12" cy="7" r="4" />
        </svg>
    ),
    Restaurant: (props) => (
        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" strokeWidth="2" strokeLinecap="round" strokeLinejoin="round" {...props}>
            <path d="M3 2v7c0 1.1.9 2 2 2h4a2 2 0 0 0 2-2V2" />
            <path d="M7 2v20" />
            <path d="M21 15V2a5 5 0 0 0-5 5v6c0 1.1.9 2 2 2h3Zm0 0v7" />
        </svg>
    ),
    Moon: (props) => (
        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" strokeWidth="2" strokeLinecap="round" strokeLinejoin="round" {...props}>
            <path d="M12 3a6 6 0 0 0 9 9 9 9 0 1 1-9-9Z" />
        </svg>
    ),
    Sun: (props) => (
        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" strokeWidth="2" strokeLinecap="round" strokeLinejoin="round" {...props}>
            <circle cx="12" cy="12" r="4" />
            <path d="M12 2v2M12 20v2M4.93 4.93l1.41 1.41M17.66 17.66l1.41 1.41M2 12h2M20 12h2M6.34 17.66l-1.41 1.41M19.07 4.93l-1.41 1.41" />
        </svg>
    ),
    WhatsApp: (props) => (
        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" strokeWidth="2" strokeLinecap="round" strokeLinejoin="round" {...props}>
            <path d="M21 11.5a8.38 8.38 0 0 1-.9 3.8 8.5 8.5 0 0 1-7.6 4.7 8.38 8.38 0 0 1-3.8-.9L3 21l1.9-5.7a8.38 8.38 0 0 1-.9-3.8 8.5 8.5 0 0 1 4.7-7.6 8.38 8.38 0 0 1 3.8-.9h.5a8.48 8.48 0 0 1 8 8v.5z" />
        </svg>
    ),
    Send: (props) => (
        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" strokeWidth="2" strokeLinecap="round" strokeLinejoin="round" {...props}>
            <line x1="22" y1="2" x2="11" y2="13" />
            <polygon points="22 2 15 22 11 13 2 9 22 2" />
        </svg>
    ),
    Delivery: (props) => (
        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" strokeWidth="2" strokeLinecap="round" strokeLinejoin="round" {...props}>
            <path d="M14 18V6a1 1 0 0 0-1-1H3a1 1 0 0 0-1 1v11a1 1 0 0 0 1 1h1M15 18H9M19 18h2a1 1 0 0 0 1-1v-3.65a1 1 0 0 0-.22-.62l-3.48-4.35A1 1 0 0 0 17.52 8H14" />
            <circle cx="17" cy="18" r="2" />
            <circle cx="7" cy="18" r="2" />
        </svg>
    ),
    Finance: (props) => (
        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" strokeWidth="2" strokeLinecap="round" strokeLinejoin="round" {...props}>
            <rect width="20" height="14" x="2" y="5" rx="2" />
            <path d="M2 10h20M6 15h4" />
        </svg>
    ),
};

const nav = [
    ['summary', Icons.Dashboard, 'Ringkasan'],
    ['orders', Icons.Orders, 'Pesanan'],
    ['kitchen', Icons.Kitchen, 'Dapur (KDS)'],
    ['whatsapp', Icons.WhatsApp, 'WhatsApp Warung'],
    ['catering', Icons.Catering, 'Katering'],
    ['delivery', Icons.Delivery, 'Pengantaran', ['OWNER_ADMIN', 'ORDER_CLERK', 'DELIVERY']],
    ['inventory', Icons.Inventory, 'Bahan Baku'],
    ['recipes', Icons.Recipes, 'Menu & Resep'],
    ['finance', Icons.Finance, 'Keuangan', ['OWNER_ADMIN']],
    ['reports', Icons.Reports, 'Laporan'],
];

/** Roles arrive as codes from the API and as objects from the first page load. */
const hasRole = (user, codes) => (user?.roles || []).some((role) => codes.includes(role?.code || role));

const ROLE_LABELS = {
    OWNER_ADMIN: 'Owner / Admin',
    ORDER_CLERK: 'Penerima Pesanan',
    KITCHEN: 'Dapur',
    INVENTORY: 'Persediaan',
    DELIVERY: 'Pengantaran',
};

const roleLabel = (user) => {
    const role = user?.roles?.[0];
    return ROLE_LABELS[role?.code || role] || 'Petugas ERP';
};

const PAYMENT_METHODS = { CASH: 'Tunai', TRANSFER: 'Transfer', QRIS: 'QRIS' };
const EXPENSE_CATEGORIES = { INGREDIENT: 'Belanja bahan', VEHICLE: 'Perawatan kendaraan', OTHER: 'Operasional lain' };

const rupiah = (value) => `Rp ${Number(value || 0).toLocaleString('id-ID')}`;
const go = (page) => { window.location.hash = page; };

/** Round a quantity to at most 3 decimals to hide floating-point noise (e.g. 50.0999999 → 50.1). */
const formatQty = (value) => Math.round(Number(value || 0) * 1000) / 1000;

function formatTime(isoStr) {
    if (!isoStr) return '-';
    try {
        const d = new Date(isoStr);
        return d.toLocaleTimeString('id-ID', { hour: '2-digit', minute: '2-digit' });
    } catch {
        return isoStr;
    }
}

function formatDate(isoStr) {
    if (!isoStr) return '-';
    try {
        const d = new Date(isoStr);
        return d.toLocaleDateString('id-ID', { day: 'numeric', month: 'short', year: 'numeric', hour: '2-digit', minute: '2-digit' });
    } catch {
        return isoStr;
    }
}

function getStatusBadge(status) {
    switch (status) {
        case 'DRAFT': return { label: 'Draft', tone: 'gray' };
        case 'CONFIRMED': return { label: 'Menunggu', tone: 'yellow' };
        case 'IN_PREPARATION': return { label: 'Dimasak', tone: 'blue' };
        case 'PARTIALLY_FULFILLED': return { label: 'Sebagian', tone: 'yellow' };
        case 'READY': return { label: 'Siap', tone: 'green' };
        case 'HANDED_OVER': return { label: 'Selesai', tone: 'mint' };
        case 'CANCELLED': return { label: 'Dibatalkan', tone: 'red' };
        default: return { label: status || 'Unknown', tone: 'gray' };
    }
}

function getOrderBadge(order) {
    if (order.delivery?.delivery_status === 'IN_TRANSIT') return { label: 'Dalam Pengantaran', tone: 'blue' };
    if (order.delivery?.delivery_status === 'DELIVERED') return { label: 'Telah Diterima', tone: 'mint' };
    return getStatusBadge(order.order_status);
}

function getPaymentBadge(status) {
    switch (status) {
        case 'PAID': return { label: 'Lunas', tone: 'green' };
        case 'PARTIAL': return { label: 'Dibayar Sebagian', tone: 'yellow' };
        case 'REFUNDED': return { label: 'Dikembalikan', tone: 'gray' };
        default: return { label: 'Belum Bayar', tone: 'red' };
    }
}

function Button({ children, light = false, onClick, disabled = false, type = 'button', className = '', style, ...props }) {
    return (
        <button
            {...props}
            className={`btn ${light ? 'light' : ''} ${className}`}
            onClick={onClick}
            disabled={disabled}
            type={type}
            style={style}
        >
            {children}
        </button>
    );
}

function Badge({ children, tone = 'mint' }) {
    return (
        <span className={`badge ${tone}`}>
            <span style={{ width: 6, height: 6, borderRadius: '50%', background: 'currentColor', opacity: 0.8 }} />
            {children}
        </span>
    );
}

function Search({ onChange, text = 'Cari...', value = '' }) {
    return (
        <label className="search">
            <Icons.Search style={{ width: 17, height: 17, color: 'var(--slate-400)', flexShrink: 0 }} />
            <input
                aria-label={text}
                onChange={(e) => onChange?.(e.target.value)}
                placeholder={text}
                value={value}
            />
        </label>
    );
}

function Tabs({ options, setValue, value }) {
    return (
        <div className="tabs">
            {options.map((x) => (
                <button
                    className={x === value ? 'active' : ''}
                    key={x}
                    onClick={() => setValue(x)}
                    type="button"
                >
                    {x}
                </button>
            ))}
        </div>
    );
}

function Heading({ action, eyebrow, subtitle, title }) {
    return (
        <header className="heading">
            <div>
                {eyebrow && <small>{eyebrow}</small>}
                <h1>{title}</h1>
                {subtitle && <p>{subtitle}</p>}
            </div>
            {action}
        </header>
    );
}

function Stat({ detail, icon, label, tone = '', value, trend = '' }) {
    return (
        <article className="stat">
            <div>
                <small>{label}</small>
                <strong>{value}</strong>
                {trend ? (
                    <span style={{ color: 'var(--primary-700)', fontWeight: 600 }}>
                        <Icons.TrendingUp style={{ width: 14, height: 14 }} /> {trend}
                    </span>
                ) : (
                    detail && <span>{detail}</span>
                )}
            </div>
            <div className={`stat-icon ${tone}`}>
                {icon}
            </div>
        </article>
    );
}

function Stats({ children, style }) {
    return <div className="stats" style={style}>{children}</div>;
}

function Panel({ children, className = '', style }) {
    return <section className={`panel ${className}`} style={style}>{children}</section>;
}

// Modal Component with Escape Keyboard Support (R-32)
function Modal({ title, onClose, children, wide = false }) {
    useEffect(() => {
        const onKeyDown = (e) => {
            if (e.key === 'Escape') onClose?.();
        };
        window.addEventListener('keydown', onKeyDown);
        return () => window.removeEventListener('keydown', onKeyDown);
    }, [onClose]);

    return (
        <div className="modal-overlay" onClick={onClose} role="dialog" aria-modal="true">
            <div className={`modal-card ${wide ? 'wide' : ''}`} onClick={(e) => e.stopPropagation()}>
                <div className="modal-header">
                    <h2>{title}</h2>
                    <button className="modal-close" onClick={onClose} type="button" aria-label="Tutup modal">×</button>
                </div>
                <div className="modal-body">{children}</div>
            </div>
        </div>
    );
}

// Toast System
function ToastContainer({ toasts }) {
    if (!toasts.length) return null;
    return (
        <div className="toast-container">
            {toasts.map((t) => (
                <div key={t.id} className={`toast ${t.type === 'error' ? 'error' : ''}`}>
                    {t.type === 'error' ? (
                        <Icons.AlertTriangle style={{ width: 18, height: 18 }} />
                    ) : (
                        <Icons.Check style={{ width: 18, height: 18 }} />
                    )}
                    <span>{t.message}</span>
                </div>
            ))}
        </div>
    );
}

// Layout with Modern Topbar & Sidebar
function Layout({ page, user, onSwitchUser, onLogout, children }) {
    const [open, setSidebar] = useState(false);
    const [showSwitcher, setShowSwitcher] = useState(false);
    const [searchVal, setSearchVal] = useState('');
    const [theme, setTheme] = useState(() => {
        if (typeof window !== 'undefined') {
            return localStorage.getItem('silih_theme') || 'light';
        }
        return 'light';
    });

    useEffect(() => {
        document.documentElement.setAttribute('data-theme', theme);
        localStorage.setItem('silih_theme', theme);
    }, [theme]);

    useEffect(() => {
        const onKeyDown = (e) => {
            if (e.key === 'Escape') {
                setSidebar(false);
            }
            if ((e.ctrlKey || e.metaKey) && e.key.toLowerCase() === 'k') {
                e.preventDefault();
                document.getElementById('topbar-global-search')?.focus();
            }
        };
        window.addEventListener('keydown', onKeyDown);
        return () => window.removeEventListener('keydown', onKeyDown);
    }, []);

    const toggleTheme = () => {
        setTheme((prev) => (prev === 'dark' ? 'light' : 'dark'));
    };

    const roleName = roleLabel(user);
    const userName = user?.name || 'Bang Ajiz';
    const initials = userName.split(' ').map((n) => n[0]).join('').slice(0, 2).toUpperCase();

    return (
        <div className="shell">
            <aside id="main-sidebar" className={`sidebar ${open ? 'open' : ''}`}>
                <button
                    className="close"
                    onClick={() => setSidebar(false)}
                    aria-label="Tutup navigasi"
                    type="button"
                >
                    ×
                </button>

                <button className="brand" onClick={() => go('summary')} type="button">
                    <div className="brand-icon">
                        <Icons.Restaurant style={{ width: 22, height: 22 }} />
                    </div>
                    <div className="brand-info">
                        <span className="brand-title">Silih Asih ERP</span>
                        <span className="brand-subtitle">Sistem Restoran & Katering</span>
                    </div>
                </button>

                <nav aria-label="Navigasi utama">
                    {nav.filter(([, , , roles]) => !roles || hasRole(user, roles)).map(([id, IconComponent, label]) => {
                        const isActive = (page === 'new-order' ? 'orders' : page) === id;
                        return (
                            <button
                                className={isActive ? 'active' : ''}
                                aria-current={isActive ? 'page' : undefined}
                                key={id}
                                onClick={() => { go(id); setSidebar(false); }}
                                type="button"
                            >
                                <IconComponent />
                                <span>{label}</span>
                            </button>
                        );
                    })}
                </nav>

                <footer>
                    <button
                        className="user-profile-button"
                        onClick={() => setShowSwitcher(true)}
                        title="Klik untuk berganti akun / peran akses"
                        type="button"
                    >
                        <div className="user-avatar">{initials}</div>
                        <div className="user-details">
                            <span className="user-name">{userName}</span>
                            <span className="user-role">{roleName}</span>
                        </div>
                        <span style={{ fontSize: 13, color: '#94a3b8' }}>▾</span>
                    </button>
                </footer>
            </aside>

            {open && <button className="backdrop" aria-label="Tutup navigasi" onClick={() => setSidebar(false)} type="button" />}

            <div className="main">
                <header className="topbar">
                    <button className="hamburger" aria-label="Buka navigasi" aria-expanded={open} aria-controls="main-sidebar" onClick={() => setSidebar(true)} type="button">☰</button>

                    <div className="topbar-search">
                        <Icons.Search style={{ width: 17, height: 17, color: 'var(--slate-400)' }} />
                        <input
                            id="topbar-global-search"
                            aria-label="Cari pesanan"
                            onChange={(e) => setSearchVal(e.target.value)}
                            onKeyDown={(e) => {
                                if (e.key === 'Enter' && searchVal.trim()) {
                                    go('orders');
                                }
                            }}
                            placeholder="Cari menu, pesanan, meja... (Tekan Enter)"
                            value={searchVal}
                        />
                        <kbd onClick={() => document.getElementById('topbar-global-search')?.focus()} style={{ cursor: 'pointer' }} title="Klik atau tekan Ctrl+K untuk mencari">Ctrl K</kbd>
                    </div>

                    <div className="topbar-actions">
                        <div className="live-pill">
                            <span className="live-dot" />
                            <span>Live Operasional</span>
                        </div>

                        <button
                            className="theme-toggle-btn"
                            onClick={toggleTheme}
                            style={{
                                width: 38,
                                height: 38,
                                borderRadius: '50%',
                                background: 'var(--slate-100)',
                                border: '1px solid var(--border-subtle)',
                                color: 'var(--text-secondary)',
                                display: 'grid',
                                placeItems: 'center',
                                cursor: 'pointer',
                            }}
                            title={`Beralih ke mode ${theme === 'dark' ? 'terang' : 'gelap'}`}
                            type="button"
                        >
                            {theme === 'dark' ? (
                                <Icons.Sun style={{ width: 18, height: 18, color: '#f59e0b' }} />
                            ) : (
                                <Icons.Moon style={{ width: 18, height: 18 }} />
                            )}
                        </button>

                        <Button onClick={() => go('new-order')} style={{ padding: '8px 14px', fontSize: 13 }}>
                            <Icons.Plus style={{ width: 16, height: 16 }} />
                            <span>Pesanan Baru</span>
                        </Button>

                        <button
                            onClick={() => setShowSwitcher(true)}
                            style={{
                                width: 38,
                                height: 38,
                                borderRadius: '50%',
                                background: 'var(--primary-100)',
                                border: '1px solid var(--primary-300)',
                                color: 'var(--primary-800)',
                                display: 'grid',
                                placeItems: 'center',
                                fontWeight: 700,
                                fontSize: 13,
                                cursor: 'pointer',
                            }}
                            title="Akun Pengguna"
                            type="button"
                        >
                            {initials}
                        </button>
                    </div>
                </header>

                <main>{children}</main>
            </div>

            {showSwitcher && (
                <UserSwitcherModal
                    currentEmail={user?.email}
                    onClose={() => setShowSwitcher(false)}
                    onLogout={onLogout}
                    onSwitch={onSwitchUser}
                />
            )}
        </div>
    );
}

// User Switcher Modal for Demo / RBAC testing
function UserSwitcherModal({ currentEmail, onClose, onSwitch, onLogout }) {
    const demoUsers = [
        { email: 'admin@silihasih.com', name: 'Bang Ajiz', role: 'Owner / Admin', badge: 'Full Akses' },
        { email: 'kasir@silihasih.com', name: 'Teh Indah', role: 'Kasir (Order Clerk)', badge: 'Pesanan & Pembayaran' },
        { email: 'dapur@silihasih.com', name: 'Mama Alek', role: 'Dapur (Kitchen KDS)', badge: 'Antrean & Masak' },
        { email: 'gudang@silihasih.com', name: 'Mama Alek', role: 'Persediaan (Inventory)', badge: 'Stok & Penerimaan' },
        { email: 'antar@silihasih.com', name: 'Bang Ajiz', role: 'Pengantaran (Delivery)', badge: 'Antar Pesanan' },
    ];

    return (
        <Modal onClose={onClose} title="Ganti Pengguna & Hak Akses">
            <p style={{ margin: 0, color: 'var(--text-secondary)', fontSize: '14px' }}>
                Pilih akun pengguna untuk menguji sistem dari sudut pandang peran yang berbeda secara langsung:
            </p>
            <div style={{ display: 'grid', gap: '10px' }}>
                {demoUsers.map((u) => {
                    const isCurrent = u.email === currentEmail;
                    return (
                        <button
                            key={u.email}
                            onClick={() => { onSwitch(u.email); onClose(); }}
                            style={{
                                border: isCurrent ? '2px solid var(--primary-600)' : '1px solid var(--border-subtle)',
                                background: isCurrent ? 'var(--primary-50)' : '#fff',
                                padding: '14px 16px',
                                borderRadius: '12px',
                                display: 'flex',
                                justifyContent: 'space-between',
                                alignItems: 'center',
                                textAlign: 'left',
                                cursor: 'pointer',
                                transition: 'all 0.15s ease',
                            }}
                            type="button"
                        >
                            <div>
                                <b style={{ color: isCurrent ? 'var(--primary-800)' : 'var(--text-primary)', fontSize: 15 }}>{u.name}</b>
                                <div style={{ fontSize: '12px', color: 'var(--text-muted)' }}>{u.role} · {u.email}</div>
                            </div>
                            <Badge tone={isCurrent ? 'green' : 'gray'}>{isCurrent ? 'Sedang Aktif' : u.badge}</Badge>
                        </button>
                    );
                })}
            </div>
            <div style={{ display: 'flex', justifyContent: 'flex-end', gap: '10px', marginTop: '10px' }}>
                <Button light onClick={() => { onLogout(); onClose(); }}>Logout</Button>
                <Button onClick={onClose}>Tutup</Button>
            </div>
        </Modal>
    );
}

// Catat pemakaian bahan aktual, lalu tandai pesanan siap
function FinishCookingModal({ orderId, onClose, onSuccess, showToast }) {
    const [order, setOrder] = useState(null);
    const [rows, setRows] = useState([]);
    const [error, setError] = useState('');
    const [saving, setSaving] = useState(false);

    useEffect(() => {
        let cancelled = false;
        api.orders.get(orderId).then((res) => {
            if (cancelled) return;
            const byIngredient = new Map();
            for (const requirement of (res.data.items || []).flatMap((item) => item.requirements || [])) {
                const row = byIngredient.get(requirement.ingredient_id) || {
                    ingredientId: requirement.ingredient_id,
                    name: requirement.ingredient?.name || 'Bahan',
                    unitId: requirement.base_unit_id,
                    unitCode: requirement.base_unit?.code || '',
                    required: 0,
                    recorded: 0,
                    // Kunci tetap selama formulir terbuka, sehingga percobaan ulang tidak memotong stok dua kali.
                    idempotencyKey: createIdempotencyKey(),
                };
                row.required += Number(requirement.rounded_quantity);
                byIngredient.set(requirement.ingredient_id, row);
            }
            for (const usage of (res.data.production?.usages || [])) {
                const row = byIngredient.get(usage.ingredient_id);
                if (row) row.recorded += Number(usage.quantity);
            }
            setRows([...byIngredient.values()].map((row) => ({
                ...row,
                quantity: String(row.recorded > 0 ? 0 : formatQty(row.required)),
            })));
            setOrder(res.data);
        }).catch((err) => {
            if (!cancelled) setError(err.message);
        });
        return () => { cancelled = true; };
    }, [orderId]);

    const handleClose = () => {
        if (!saving) onClose();
    };

    const handleSubmit = async (event) => {
        event.preventDefault();
        if (rows.some((row) => row.quantity.trim() === '' || !Number.isFinite(Number(row.quantity)) || Number(row.quantity) < 0)) {
            setError('Isi jumlah pemakaian setiap bahan dengan angka nol atau lebih.');
            return;
        }
        setSaving(true);
        setError('');
        try {
            for (const row of rows) {
                if (Number(row.quantity) > 0) {
                    await api.kitchen.usage(order.id, {
                        ingredient_id: row.ingredientId,
                        source_quantity: Number(row.quantity),
                        source_unit_id: row.unitId,
                    }, order.lock_version, row.idempotencyKey);
                }
            }
            const current = (await api.orders.get(order.id)).data;
            for (const item of (current.items || [])) {
                const unfulfilled = Number(item.quantity) - Number(item.fulfilled_quantity || 0);
                if (unfulfilled > 0) {
                    await api.kitchen.fulfillment(order.id, {
                        order_item_id: item.id,
                        quantity: unfulfilled,
                    }, current.lock_version);
                }
            }
            await api.kitchen.ready(order.id, current.lock_version);
            showToast(`Pemakaian bahan tercatat. Pesanan ${order.order_number} siap disajikan!`);
            onSuccess();
        } catch (err) {
            setError(err.message);
        } finally {
            setSaving(false);
        }
    };

    return (
        <Modal onClose={handleClose} title="Catat Pemakaian Bahan">
            {!order ? <p role={error ? 'alert' : 'status'}>{error || 'Memuat kebutuhan bahan...'}</p> : (
                <form onSubmit={handleSubmit} style={{ display: 'grid', gap: 16 }}>
                    <p style={{ margin: 0 }}>
                        Pesanan <b>{order.order_number}</b>. Sesuaikan dengan jumlah yang benar-benar dipakai. Stok fisik berkurang sebesar angka ini.
                    </p>
                    {rows.map((row, index) => (
                        <div className="form-group" key={row.ingredientId}>
                            <label htmlFor={`usage-${index}`}>{row.name} ({row.unitCode})</label>
                            <input
                                aria-describedby={`usage-help-${index}`}
                                className="form-control"
                                disabled={saving}
                                id={`usage-${index}`}
                                min="0"
                                onChange={(event) => setRows((current) => current.map((item, rowIndex) => rowIndex === index ? { ...item, quantity: event.target.value } : item))}
                                step="any"
                                type="number"
                                value={row.quantity}
                            />
                            <small id={`usage-help-${index}`}>
                                Kebutuhan resep: {formatQty(row.required)} {row.unitCode}
                                {row.recorded > 0 && ` · Sudah tercatat: ${formatQty(row.recorded)} ${row.unitCode}. Isi hanya tambahannya.`}
                            </small>
                        </div>
                    ))}
                    {error && <p role="alert">{error}</p>}
                    <div style={{ display: 'flex', justifyContent: 'flex-end', flexWrap: 'wrap', gap: 10 }}>
                        <Button light disabled={saving} onClick={handleClose}>Batal</Button>
                        <Button disabled={saving} type="submit">{saving ? 'Menyimpan...' : 'Simpan & Tandai Siap'}</Button>
                    </div>
                </form>
            )}
        </Modal>
    );
}

// Order Detail Modal with Action Buttons
// Tagihan, riwayat pembayaran, dan formulir pencatatan pembayaran
function PaymentSection({ order, canRecord, onSaved, showToast }) {
    const billing = order.billing;
    const [amount, setAmount] = useState('');
    const [method, setMethod] = useState('CASH');
    const [error, setError] = useState('');
    const [saving, setSaving] = useState(false);
    // Kunci berganti hanya setelah berhasil, sehingga percobaan ulang tidak mencatat pembayaran dua kali.
    const [idempotencyKey, setIdempotencyKey] = useState(createIdempotencyKey);

    if (!billing) return null;

    const badge = getPaymentBadge(order.payment_status);
    const canPay = canRecord && order.order_status !== 'CANCELLED' && billing.remaining_amount > 0;

    const handleSubmit = async (event) => {
        event.preventDefault();
        if (!(Number(amount) > 0)) {
            setError('Isi nominal pembayaran lebih dari nol.');
            return;
        }
        setSaving(true);
        setError('');
        try {
            await api.orders.pay(order.id, { amount: Number(amount), payment_method: method }, idempotencyKey);
            setIdempotencyKey(createIdempotencyKey());
            setAmount('');
            showToast('Pembayaran berhasil dicatat.');
            await onSaved();
        } catch (err) {
            setError(err.message);
        } finally {
            setSaving(false);
        }
    };

    return (
        <section aria-label="Pembayaran">
            <div style={{ display: 'flex', justifyContent: 'space-between', alignItems: 'center', gap: 10, marginBottom: 10 }}>
                <h4 style={{ margin: 0, fontSize: '15px' }}>Pembayaran</h4>
                <Badge tone={badge.tone}>{badge.label}</Badge>
            </div>
            <div className="cart-line"><span>Total tagihan</span><b>{rupiah(billing.total_amount)}</b></div>
            {(order.payments || []).map((payment) => (
                <div className="cart-line" key={payment.id}>
                    <span>{PAYMENT_METHODS[payment.payment_method]} · {formatDate(payment.paid_at)} · {payment.recorded_by_name}</span>
                    <b>− {rupiah(payment.amount)}</b>
                </div>
            ))}
            <div className="cart-line"><b>Sisa tagihan</b><b>{rupiah(billing.remaining_amount)}</b></div>
            {order.payment_status === 'PAID' && !order.payments?.length && (
                <small style={{ color: 'var(--text-muted)' }}>Ditandai lunas sebelum pencatatan pembayaran tersedia, sehingga tidak masuk arus kas.</small>
            )}
            {order.order_status !== 'CANCELLED' && billing.total_amount <= 0 && (
                <small style={{ color: 'var(--text-muted)' }}>Harga pesanan belum diisi, sehingga pembayaran belum dapat dicatat.</small>
            )}
            {canPay && (
                <form onSubmit={handleSubmit} style={{ display: 'flex', flexWrap: 'wrap', gap: 10, alignItems: 'end', marginTop: 10 }}>
                    <div className="form-group" style={{ flex: '1 1 160px' }}>
                        <label htmlFor="payment-amount">Nominal dibayar (Rp)</label>
                        <input className="form-control" disabled={saving} id="payment-amount" inputMode="numeric" min="1" onChange={(event) => setAmount(event.target.value)} step="any" type="number" value={amount} />
                    </div>
                    <div className="form-group" style={{ flex: '1 1 130px' }}>
                        <label htmlFor="payment-method">Metode</label>
                        <select className="form-control" disabled={saving} id="payment-method" onChange={(event) => setMethod(event.target.value)} value={method}>
                            {Object.entries(PAYMENT_METHODS).map(([code, label]) => <option key={code} value={code}>{label}</option>)}
                        </select>
                    </div>
                    <Button light disabled={saving} onClick={() => setAmount(String(billing.remaining_amount))}>Isi Sisa</Button>
                    <Button disabled={saving} type="submit">{saving ? 'Menyimpan...' : 'Catat Pembayaran'}</Button>
                </form>
            )}
            {error && <p role="alert" style={{ color: 'var(--danger)', margin: '8px 0 0' }}>{error}</p>}
        </section>
    );
}

// Alamat tujuan dan status pengantaran
function DeliverySection({ order, canEdit, onSaved, showToast }) {
    const delivery = order.delivery;
    const [editing, setEditing] = useState(false);
    const [address, setAddress] = useState(delivery?.address || '');
    const [contact, setContact] = useState(delivery?.recipient_contact || '');
    const [error, setError] = useState('');
    const [saving, setSaving] = useState(false);

    const editable = canEdit
        && !['HANDED_OVER', 'CANCELLED'].includes(order.order_status)
        && (!delivery || delivery.delivery_status === 'PENDING');

    if (!delivery && !editable) return null;

    const handleSubmit = async (event) => {
        event.preventDefault();
        if (!address.trim() || !contact.trim()) {
            setError('Alamat tujuan dan kontak penerima wajib diisi.');
            return;
        }
        setSaving(true);
        setError('');
        try {
            await api.deliveries.save(order.id, { address: address.trim(), recipient_contact: contact.trim() }, order.lock_version);
            showToast('Alamat pengantaran tersimpan.');
            setEditing(false);
            await onSaved();
        } catch (err) {
            setError(err.message);
        } finally {
            setSaving(false);
        }
    };

    return (
        <section aria-label="Pengantaran">
            <div style={{ display: 'flex', justifyContent: 'space-between', alignItems: 'center', gap: 10, marginBottom: 10 }}>
                <h4 style={{ margin: 0, fontSize: '15px' }}>Pengantaran</h4>
                {editable && !editing && <Button light onClick={() => setEditing(true)}>{delivery ? 'Ubah Alamat' : 'Tambah Alamat Antar'}</Button>}
            </div>
            {editing ? (
                <form onSubmit={handleSubmit} style={{ display: 'grid', gap: 12 }}>
                    <div className="form-group">
                        <label htmlFor="delivery-address">Alamat tujuan</label>
                        <textarea className="form-control" id="delivery-address" maxLength={500} onChange={(event) => setAddress(event.target.value)} rows="2" value={address} />
                    </div>
                    <div className="form-group">
                        <label htmlFor="delivery-contact">Kontak penerima</label>
                        <input className="form-control" id="delivery-contact" maxLength={50} onChange={(event) => setContact(event.target.value)} type="tel" value={contact} />
                    </div>
                    {error && <p role="alert" style={{ color: 'var(--danger)', margin: 0 }}>{error}</p>}
                    <div style={{ display: 'flex', justifyContent: 'flex-end', gap: 10 }}>
                        <Button light disabled={saving} onClick={() => setEditing(false)}>Batal</Button>
                        <Button disabled={saving} type="submit">{saving ? 'Menyimpan...' : 'Simpan Alamat'}</Button>
                    </div>
                </form>
            ) : delivery && (
                <div style={{ fontSize: 14, display: 'grid', gap: 4 }}>
                    <span>{delivery.address}</span>
                    <span>Kontak: <b>{delivery.recipient_contact}</b></span>
                    {delivery.courier_name && <span>Petugas: <b>{delivery.courier_name}</b></span>}
                    {delivery.dispatched_at && <span>Berangkat: <b>{formatDate(delivery.dispatched_at)}</b></span>}
                    {delivery.delivered_at && <span>Diterima: <b>{formatDate(delivery.delivered_at)}</b></span>}
                </div>
            )}
        </section>
    );
}

function LateBadge({ order }) {
    return order.is_late ? <Badge tone="red">Terlambat</Badge> : null;
}

function lockedAllocations(order) {
    return (order.allocations || []).filter((allocation) => allocation.status !== 'RELEASED');
}

function toLocalInput(isoStr) {
    const date = new Date(isoStr);
    return new Date(date.getTime() - date.getTimezoneOffset() * 60000).toISOString().slice(0, 16);
}

function EditOrderModal({ order, onClose, onSuccess, showToast }) {
    const initialTarget = toLocalInput(order.target_at);
    const [customerName, setCustomerName] = useState(order.customer_name || '');
    const [targetAt, setTargetAt] = useState(initialTarget);
    const [notes, setNotes] = useState(order.notes || '');
    const [menus, setMenus] = useState([]);
    const [cart, setCart] = useState(() => (order.items || []).reduce(
        (acc, item) => ({ ...acc, [item.menu_id]: (acc[item.menu_id] || 0) + Number(item.quantity) }),
        {}
    ));
    const [error, setError] = useState('');
    const [saving, setSaving] = useState(false);

    useEffect(() => {
        api.menus.list({ active: true, per_page: 50 })
            .then((res) => setMenus(res.data || []))
            .catch((err) => setError(err.message));
    }, []);

    // Menus already on the order keep their agreed price and stay listed even when no longer sold.
    const rows = useMemo(() => {
        const ordered = new Map((order.items || []).map((item) => [
            item.menu_id,
            { id: item.menu_id, name: item.menu_name_snapshot, price: item.unit_price },
        ]));
        return [...ordered.values(), ...menus.filter((menu) => !ordered.has(menu.id) && menu.price != null)];
    }, [menus, order.items]);

    const total = rows.reduce((sum, row) => sum + Number(row.price || 0) * (cart[row.id] || 0), 0);

    const handleSubmit = async (event) => {
        event.preventDefault();
        const items = Object.entries(cart)
            .filter(([, quantity]) => quantity > 0)
            .map(([menuId, quantity]) => ({ menu_id: menuId, quantity }));

        if (items.length === 0) {
            setError('Pesanan harus berisi minimal satu menu. Untuk menghapus semuanya, batalkan pesanan.');
            return;
        }
        if (!customerName.trim() || !targetAt) {
            setError('Nama pelanggan dan waktu target wajib diisi.');
            return;
        }

        setSaving(true);
        setError('');
        try {
            await api.orders.update(order.id, {
                customer_name: customerName.trim(),
                target_at: targetAt === initialTarget ? order.target_at : new Date(targetAt).toISOString(),
                notes: notes.trim() || null,
                items,
            }, order.lock_version);
            showToast('Pesanan berhasil diubah dan alokasi bahan diperbarui.');
            onSuccess();
        } catch (err) {
            setError(err.message);
            setSaving(false);
        }
    };

    return (
        <Modal onClose={onClose} title={`Ubah Pesanan ${order.order_number}`} wide>
            <form onSubmit={handleSubmit} style={{ display: 'grid', gap: 14 }}>
                <div className="form-group">
                    <label htmlFor="edit-order-customer">Nomor Meja / Nama Pelanggan *</label>
                    <input className="form-control" id="edit-order-customer" maxLength={120} onChange={(event) => setCustomerName(event.target.value)} value={customerName} />
                </div>
                <div className="form-group">
                    <label htmlFor="edit-order-target">Waktu Target Penyajian *</label>
                    <input className="form-control" id="edit-order-target" onChange={(event) => setTargetAt(event.target.value)} type="datetime-local" value={targetAt} />
                </div>
                <div className="form-group">
                    <label htmlFor="edit-order-notes">Catatan Khusus (Dapur / Alergi)</label>
                    <textarea className="form-control" id="edit-order-notes" maxLength={1000} onChange={(event) => setNotes(event.target.value)} rows="2" value={notes} />
                </div>

                <div>
                    <h4 style={{ margin: '0 0 6px', fontSize: 15 }}>Menu & Porsi</h4>
                    {rows.map((row) => {
                        const count = cart[row.id] || 0;
                        return (
                            <div key={row.id} style={{ display: 'flex', justifyContent: 'space-between', alignItems: 'center', gap: 12, padding: '8px 0', borderBottom: '1px solid var(--border-subtle)' }}>
                                <span style={{ fontSize: 14 }}>
                                    {row.name}
                                    <small style={{ display: 'block', color: 'var(--text-muted)' }}>{rupiah(row.price)}</small>
                                </span>
                                <div className="stepper">
                                    <button aria-label={`Kurangi ${row.name}`} onClick={() => setCart({ ...cart, [row.id]: Math.max(0, count - 1) })} type="button">−</button>
                                    <span style={{ minWidth: 20, textAlign: 'center', fontWeight: 600, fontSize: 13 }}>{count}</span>
                                    <button aria-label={`Tambah ${row.name}`} className="plus" onClick={() => setCart({ ...cart, [row.id]: count + 1 })} type="button">＋</button>
                                </div>
                            </div>
                        );
                    })}
                </div>

                <div style={{ textAlign: 'right', fontSize: 16 }}>Total Tagihan: <b>{rupiah(total)}</b></div>
                {error && <p role="alert" style={{ color: 'var(--danger)', margin: 0 }}>{error}</p>}
                <div style={{ display: 'flex', justifyContent: 'flex-end', gap: 10 }}>
                    <Button light disabled={saving} onClick={onClose}>Batal</Button>
                    <Button disabled={saving} type="submit">{saving ? 'Menyimpan...' : 'Simpan Perubahan'}</Button>
                </div>
            </form>
        </Modal>
    );
}

function OrderDetailModal({ orderId, onClose, onRefresh, showToast, user }) {
    const [order, setOrder] = useState(null);
    const [loading, setLoading] = useState(true);
    const [actionLoading, setActionLoading] = useState(false);
    const [finishing, setFinishing] = useState(false);
    const [editing, setEditing] = useState(false);

    const loadOrder = useCallback(async () => {
        setLoading(true);
        try {
            const res = await api.orders.get(orderId);
            setOrder(res.data);
        } catch (err) {
            showToast(err.message, 'error');
        } finally {
            setLoading(false);
        }
    }, [orderId, showToast]);

    useEffect(() => {
        loadOrder();
    }, [loadOrder]);

    const handleConfirm = async () => {
        setActionLoading(true);
        try {
            await api.orders.confirm(order.id, order.lock_version, false);
            showToast('Pesanan berhasil dikonfirmasi & bahan dialokasikan!');
            await loadOrder();
            onRefresh?.();
        } catch (err) {
            showToast(err.message, 'error');
        } finally {
            setActionLoading(false);
        }
    };

    const handleCancel = async () => {
        const reason = window.prompt('Masukkan alasan pembatalan pesanan:');
        if (reason === null) return;
        setActionLoading(true);
        try {
            await api.orders.cancel(order.id, order.lock_version, reason);
            showToast('Pesanan berhasil dibatalkan.');
            await loadOrder();
            onRefresh?.();
        } catch (err) {
            showToast(err.message, 'error');
        } finally {
            setActionLoading(false);
        }
    };

    const handleStartProduction = async () => {
        setActionLoading(true);
        try {
            await api.kitchen.start(order.id, order.lock_version);
            showToast('Pengerjaan dapur dimulai!');
            await loadOrder();
            onRefresh?.();
        } catch (err) {
            showToast(err.message, 'error');
        } finally {
            setActionLoading(false);
        }
    };

    const handleHandOver = async () => {
        setActionLoading(true);
        try {
            await api.kitchen.handOver(order.id, order.lock_version);
            showToast('Pesanan berhasil diserahkan ke pelanggan!');
            await loadOrder();
            onRefresh?.();
        } catch (err) {
            showToast(err.message, 'error');
        } finally {
            setActionLoading(false);
        }
    };

    if (loading || !order) {
        return (
            <Modal onClose={onClose} title="Detail Pesanan">
                <p style={{ padding: 20, textAlign: 'center', color: 'var(--text-muted)' }}>Memuat data pesanan...</p>
            </Modal>
        );
    }

    if (finishing) {
        return (
            <FinishCookingModal
                onClose={() => setFinishing(false)}
                onSuccess={() => {
                    setFinishing(false);
                    loadOrder();
                    onRefresh?.();
                }}
                orderId={order.id}
                showToast={showToast}
            />
        );
    }

    const reload = async () => {
        await loadOrder();
        onRefresh?.();
    };

    if (editing) {
        return (
            <EditOrderModal
                onClose={() => setEditing(false)}
                onSuccess={() => {
                    setEditing(false);
                    reload();
                }}
                order={order}
                showToast={showToast}
            />
        );
    }

    const badge = getOrderBadge(order);
    const totalAmount = (order.items || []).reduce(
        (sum, item) => sum + (Number(item.quantity) * Number(item.unit_price || 0)),
        0
    );

    return (
        <Modal onClose={onClose} title={`Pesanan ${order.order_number}`} wide>
            <div style={{ display: 'flex', justifyContent: 'space-between', alignItems: 'center', flexWrap: 'wrap', gap: '10px' }}>
                <div>
                    <h3 style={{ margin: '0 0 4px', fontSize: 18 }}>{order.customer_name || 'Pelanggan Langsung'}</h3>
                    <small style={{ color: 'var(--text-muted)' }}>
                        Target: <b>{formatDate(order.target_at)}</b> · Tipe: <b>{order.order_type}</b>
                    </small>
                </div>
                <div style={{ display: 'flex', gap: '8px' }}>
                    <Badge tone={order.order_type === 'CATERING' ? 'yellow' : 'mint'}>{order.order_type}</Badge>
                    <Badge tone={badge.tone}>{badge.label}</Badge>
                    <LateBadge order={order} />
                </div>
            </div>

            {order.notes && (
                <div style={{ background: '#f8faf9', padding: '14px', borderRadius: '10px', borderLeft: '4px solid var(--primary-600)' }}>
                    <small style={{ color: 'var(--text-muted)', fontWeight: 600 }}>Catatan Khusus Pesanan:</small>
                    <p style={{ margin: '4px 0 0', fontSize: '14px', color: 'var(--text-primary)' }}>{order.notes}</p>
                </div>
            )}

            <div>
                <h4 style={{ margin: '0 0 10px', fontSize: '15px' }}>Daftar Hidangan & Porsi</h4>
                <div className="table-wrap">
                    <table>
                        <thead>
                            <tr>
                                <th>Menu</th>
                                <th>Jumlah</th>
                                <th>Status Masak</th>
                                <th>Harga Satuan</th>
                                <th>Subtotal</th>
                            </tr>
                        </thead>
                        <tbody>
                            {(order.items || []).map((item) => (
                                <tr key={item.id}>
                                    <td><b>{item.menu_name_snapshot}</b></td>
                                    <td>{item.quantity} porsi</td>
                                    <td>
                                        <Badge tone={item.fulfilled_quantity >= item.quantity ? 'green' : 'yellow'}>
                                            {item.fulfilled_quantity || 0} / {item.quantity} Selesai
                                        </Badge>
                                    </td>
                                    <td>{rupiah(item.unit_price)}</td>
                                    <td><b>{rupiah(Number(item.quantity) * Number(item.unit_price || 0))}</b></td>
                                </tr>
                            ))}
                        </tbody>
                    </table>
                </div>
                <div style={{ textAlign: 'right', marginTop: '14px', fontSize: '16px' }}>
                    Total Nilai Transaksi: <b style={{ color: 'var(--primary-700)', fontSize: 18 }}>{rupiah(totalAmount)}</b>
                </div>
            </div>

            {lockedAllocations(order).length > 0 && (
                <div>
                    <h4 style={{ margin: '0 0 10px', fontSize: '15px' }}>Bahan Baku Terkunci di Gudang</h4>
                    <div style={{ display: 'grid', gridTemplateColumns: 'repeat(auto-fill, minmax(200px, 1fr))', gap: '10px' }}>
                        {lockedAllocations(order).map((alloc) => (
                            <div key={alloc.id} style={{ background: 'var(--slate-50)', padding: '12px', borderRadius: '10px', fontSize: '13px', border: '1px solid var(--border-subtle)' }}>
                                <b style={{ display: 'block', marginBottom: 2 }}>{alloc.ingredient?.name || 'Bahan'}</b>
                                <div style={{ color: 'var(--primary-700)', fontWeight: 600 }}>
                                    {Number(alloc.allocated_quantity)} {alloc.ingredient?.base_unit?.code || ''}
                                </div>
                            </div>
                        ))}
                    </div>
                </div>
            )}

            <DeliverySection
                canEdit={hasRole(user, ['OWNER_ADMIN', 'ORDER_CLERK'])}
                key={`delivery-${order.lock_version}`}
                onSaved={reload}
                order={order}
                showToast={showToast}
            />

            <PaymentSection
                canRecord={hasRole(user, ['OWNER_ADMIN', 'ORDER_CLERK'])}
                onSaved={reload}
                order={order}
                showToast={showToast}
            />

            <div style={{ display: 'flex', justifyContent: 'flex-end', gap: '10px', marginTop: '16px', flexWrap: 'wrap' }}>
                {['DRAFT', 'CONFIRMED'].includes(order.order_status) && hasRole(user, ['OWNER_ADMIN', 'ORDER_CLERK']) && (
                    <Button light disabled={actionLoading} onClick={() => setEditing(true)}>Ubah Pesanan</Button>
                )}

                {order.order_status === 'DRAFT' && (
                    <>
                        <Button light disabled={actionLoading} onClick={handleCancel}>Batalkan</Button>
                        <Button disabled={actionLoading} onClick={handleConfirm}>✓ Konfirmasi Pesanan</Button>
                    </>
                )}

                {order.order_status === 'CONFIRMED' && (
                    <>
                        <Button light disabled={actionLoading} onClick={handleCancel}>Batalkan</Button>
                        <Button disabled={actionLoading} onClick={handleStartProduction}>▷ Mulai Pengerjaan Dapur</Button>
                    </>
                )}

                {(order.order_status === 'IN_PREPARATION' || order.order_status === 'PARTIALLY_FULFILLED') && (
                    <Button disabled={actionLoading} onClick={() => setFinishing(true)}>✓ Tandai Siap Saji</Button>
                )}

                {order.order_status === 'READY' && order.delivery && hasRole(user, ['OWNER_ADMIN', 'ORDER_CLERK', 'DELIVERY']) && (
                    <Button onClick={() => { go('delivery'); onClose(); }}>Buka Menu Pengantaran</Button>
                )}

                {order.order_status === 'READY' && !order.delivery && (
                    <Button disabled={actionLoading} onClick={handleHandOver}>✓ Serahkan ke Pelanggan</Button>
                )}

                <Button light onClick={onClose}>Tutup</Button>
            </div>
        </Modal>
    );
}

// Modern Order Table Component
function OrderTable({ orders = [], onSelectOrder }) {
    if (!orders.length) {
        return (
            <div style={{ padding: '48px', textAlign: 'center', color: 'var(--text-muted)' }}>
                <Icons.Orders style={{ width: 36, height: 36, margin: '0 auto 12px', opacity: 0.4 }} />
                <p>Belum ada data pesanan yang sesuai dengan filter ini.</p>
            </div>
        );
    }

    return (
        <div className="table-wrap">
            <table>
                <thead>
                    <tr>
                        <th>No. Pesanan</th>
                        <th>Pelanggan / Meja</th>
                        <th>Item Menu Terpesan</th>
                        <th>Waktu Target</th>
                        <th>Status</th>
                        <th>Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    {orders.map((o) => {
                        const badge = getOrderBadge(o);
                        const paymentBadge = getPaymentBadge(o.payment_status);
                        const itemsSummary = (o.items || [])
                            .map((it) => `${it.quantity}x ${it.menu_name_snapshot}`)
                            .join(', ') || '-';
                        const customerInitials = (o.customer_name || 'PL').slice(0, 2).toUpperCase();

                        return (
                            <tr key={o.id}>
                                <td className="id">
                                    <span>{o.order_number}</span>
                                </td>
                                <td>
                                    <div style={{ display: 'flex', alignItems: 'center', gap: 10 }}>
                                        <div style={{
                                            width: 32,
                                            height: 32,
                                            borderRadius: '50%',
                                            background: o.order_type === 'CATERING' ? 'var(--purple-bg)' : 'var(--primary-50)',
                                            color: o.order_type === 'CATERING' ? 'var(--purple)' : 'var(--primary-700)',
                                            display: 'grid',
                                            placeItems: 'center',
                                            fontSize: 11,
                                            fontWeight: 700,
                                        }}>
                                            {customerInitials}
                                        </div>
                                        <div>
                                            <b>{o.customer_name || 'Pelanggan Langsung'}</b>
                                            <div style={{ fontSize: '11px', color: 'var(--text-muted)' }}>{o.order_type}</div>
                                        </div>
                                    </div>
                                </td>
                                <td style={{ maxWidth: '300px', whiteSpace: 'nowrap', overflow: 'hidden', textOverflow: 'ellipsis' }} title={itemsSummary}>
                                    {itemsSummary}
                                </td>
                                <td>
                                    <span style={{ display: 'flex', alignItems: 'center', gap: 5, fontSize: 13 }}>
                                        <Icons.Clock style={{ width: 14, height: 14, color: 'var(--slate-400)' }} />
                                        {formatTime(o.target_at)}
                                    </span>
                                </td>
                                <td>
                                    <div style={{ display: 'grid', justifyItems: 'start', gap: 6, whiteSpace: 'nowrap' }}>
                                        <Badge tone={badge.tone}>{badge.label}</Badge>
                                        <LateBadge order={o} />
                                        {o.order_status !== 'CANCELLED' && <Badge tone={paymentBadge.tone}>{paymentBadge.label}</Badge>}
                                    </div>
                                </td>
                                <td>
                                    <button className="detail" onClick={() => onSelectOrder(o.id)} type="button">
                                        Detail
                                    </button>
                                </td>
                            </tr>
                        );
                    })}
                </tbody>
            </table>
        </div>
    );
}

// 1. SUMMARY VIEW
function Summary({ onSelectOrder }) {
    const [report, setReport] = useState(null);
    const [orders, setOrders] = useState([]);
    const [criticalStock, setCriticalStock] = useState([]);
    const [filter, setFilter] = useState('Semua');
    const [loading, setLoading] = useState(true);
    const [error, setError] = useState(null);

    const loadData = useCallback(async () => {
        setLoading(true);
        setError(null);
        try {
            const [reportRes, ordersRes, criticalRes] = await Promise.all([
                api.reports.operations().catch(() => ({ kpi: {}, distribution: {} })),
                api.orders.list({ per_page: 15 }).catch(() => ({ data: [] })),
                api.inventory.balances({ availability: 'critical', per_page: 5 }).catch(() => ({ data: [] })),
            ]);
            setReport(reportRes);
            setOrders(ordersRes.data || []);
            setCriticalStock(criticalRes.data || []);
        } catch (err) {
            setError(err.message || 'Gagal memuat ringkasan operasional.');
        } finally {
            setLoading(false);
        }
    }, []);

    useEffect(() => {
        loadData();
    }, [loadData]);

    const activeOrders = useMemo(() => {
        return orders.filter((o) => ['CONFIRMED', 'IN_PREPARATION', 'PARTIALLY_FULFILLED', 'READY'].includes(o.order_status));
    }, [orders]);

    const filteredRows = useMemo(() => {
        if (filter === 'Semua') return activeOrders;
        if (filter === 'Menunggu') return orders.filter((o) => o.order_status === 'CONFIRMED');
        if (filter === 'Dimasak') return orders.filter((o) => ['IN_PREPARATION', 'PARTIALLY_FULFILLED'].includes(o.order_status));
        if (filter === 'Siap') return orders.filter((o) => o.order_status === 'READY');
        return activeOrders;
    }, [activeOrders, orders, filter]);

    const nextCatering = useMemo(() => {
        return orders.find((o) => o.order_type === 'CATERING' && o.order_status !== 'CANCELLED');
    }, [orders]);

    const kpi = report?.kpi || {};
    const todayStr = new Date().toLocaleDateString('id-ID', { day: 'numeric', month: 'long', year: 'numeric' });

    return (
        <>
            <Heading
                action={
                    <Button onClick={() => go('new-order')}>
                        <Icons.Plus style={{ width: 17, height: 17 }} />
                        <span>Pesanan Baru</span>
                    </Button>
                }
                eyebrow={`OPERASIONAL HARI INI · ${todayStr.toUpperCase()}`}
                subtitle="Pantau alur kerja dapur, katering, dan ketersediaan bahan baku dalam satu kendali."
                title="Ringkasan Operasional"
            />

            {error && (
                <div style={{
                    background: 'var(--danger-bg)',
                    border: '1px solid var(--danger-border)',
                    color: 'var(--danger)',
                    padding: '14px 18px',
                    borderRadius: '12px',
                    marginBottom: '20px',
                    display: 'flex',
                    alignItems: 'center',
                    justifyContent: 'space-between',
                    gap: '12px',
                }}>
                    <div style={{ display: 'flex', alignItems: 'center', gap: '10px' }}>
                        <Icons.AlertTriangle style={{ width: 20, height: 20, flexShrink: 0 }} />
                        <span><b>Koneksi Terganggu:</b> {error}</span>
                    </div>
                    <Button light onClick={loadData} style={{ padding: '6px 12px', fontSize: 13 }}>
                        Coba Lagi
                    </Button>
                </div>
            )}

            <Stats>
                <Stat
                    detail="Memerlukan pemrosesan dapur"
                    icon={<Icons.Orders style={{ width: 22, height: 22 }} />}
                    label="Pesanan Aktif"
                    value={loading ? '...' : (kpi.in_preparation_orders || 0) + (orders.filter((o) => o.order_status === 'CONFIRMED').length || 0)}
                />
                <Stat
                    detail="Acara terjadwal"
                    icon={<Icons.Catering style={{ width: 22, height: 22 }} />}
                    label="Katering Aktif"
                    tone="purple"
                    value={loading ? '...' : (report?.distribution?.catering_orders || orders.filter((o) => o.order_type === 'CATERING').length || 0)}
                />
                <Stat
                    detail="Di bawah batas aman stok"
                    icon={<Icons.AlertTriangle style={{ width: 22, height: 22 }} />}
                    label="Bahan Perlu Belanja"
                    tone={criticalStock.length > 0 ? 'red' : ''}
                    value={loading ? '...' : criticalStock.length}
                />
                <Stat
                    detail="Akumulasi non-dibatalkan"
                    icon={<Icons.TrendingUp style={{ width: 22, height: 22 }} />}
                    label="Omset Berjalan"
                    value={loading ? '...' : rupiah(kpi.total_revenue || 0)}
                />
            </Stats>

            <div className="overview">
                <Panel>
                    <div className="panel-head">
                        <h2>Daftar Pesanan Sedang Diproses</h2>
                        <Tabs options={['Semua', 'Menunggu', 'Dimasak', 'Siap']} setValue={setFilter} value={filter} />
                    </div>
                    <OrderTable orders={filteredRows} onSelectOrder={onSelectOrder} />
                </Panel>

                <div className="side-stack">
                    <Panel className="attention">
                        <div className="panel-head">
                            <h2 style={{ display: 'flex', alignItems: 'center', gap: 8 }}>
                                <Icons.AlertTriangle style={{ width: 18, height: 18, color: 'var(--danger)' }} />
                                Perlu Perhatian Dapur
                            </h2>
                            <Badge tone={criticalStock.length > 0 ? 'red' : 'mint'}>
                                {criticalStock.length > 0 ? 'Stok Kritis' : 'Stok Aman'}
                            </Badge>
                        </div>
                        <p style={{ fontSize: 13, color: 'var(--text-secondary)' }}>
                            Bahan baku di bawah batas operasional aman yang memerlukan pembelian tambahan:
                        </p>
                        {criticalStock.length > 0 ? (
                            criticalStock.map((ing) => (
                                <div className="stock-card" key={ing.id}>
                                    <div>
                                        <b>{ing.name}</b>
                                        <small style={{ display: 'block' }}>Satuan dasar: {ing.base_unit?.code}</small>
                                    </div>
                                    <div style={{ textAlign: 'right' }}>
                                        <b style={{ color: 'var(--danger)' }}>{Number(ing.physical_quantity)} {ing.base_unit?.code}</b>
                                        <small style={{ display: 'block' }}>Tersedia: {formatQty(ing.available_quantity)}</small>
                                    </div>
                                </div>
                            ))
                        ) : (
                            <div style={{ padding: '16px 0', color: 'var(--text-muted)', fontSize: '13px' }}>
                                Semua kuantitas bahan baku aman untuk operasional hari ini.
                            </div>
                        )}
                        <Button light onClick={() => go('inventory')} style={{ width: '100%', marginTop: 8 }}>
                            <Icons.Inventory style={{ width: 16, height: 16 }} />
                            <span>Buka Manajemen Bahan Baku</span>
                        </Button>
                    </Panel>

                    {nextCatering ? (
                        <div className="next-event">
                            <Badge tone="mint">KATERING TERDEKAT</Badge>
                            <h3>{nextCatering.customer_name}</h3>
                            <p>
                                {(nextCatering.items || []).map((it) => `${it.quantity} porsi ${it.menu_name_snapshot}`).join(', ')}
                            </p>
                            <small>◷ Siap kirim: {formatDate(nextCatering.target_at)}</small>
                            <div style={{ marginTop: 14 }}>
                                <Button light onClick={() => onSelectOrder(nextCatering.id)} style={{ width: '100%' }}>
                                    Lihat Detail Alokasi Katering
                                </Button>
                            </div>
                        </div>
                    ) : (
                        <div className="next-event">
                            <Badge tone="mint">KATERING</Badge>
                            <h3>Belum Ada Acara Katering</h3>
                            <p>Buat jadwal katering untuk pesanan acara besar & seminar.</p>
                            <Button light onClick={() => go('new-order')} style={{ width: '100%' }}>
                                ＋ Buat Katering Baru
                            </Button>
                        </div>
                    )}
                </div>
            </div>
        </>
    );
}

// 2. ORDERS VIEW
function Orders({ onSelectOrder }) {
    const [q, setQ] = useState('');
    const [type, setType] = useState('Semua');
    const [statusFilter, setStatusFilter] = useState('Semua');
    const [orders, setOrders] = useState([]);
    const [meta, setMeta] = useState({});
    const [loading, setLoading] = useState(true);

    const loadOrders = useCallback(async ({ silent = false } = {}) => {
        if (!silent) setLoading(true);
        try {
            const params = {};
            if (q.trim()) params.q = q.trim();
            if (type === 'Langsung') params.order_type = 'DIRECT';
            if (type === 'Katering') params.order_type = 'CATERING';
            if (statusFilter !== 'Semua') params.order_status = statusFilter;

            const res = await api.orders.list(params);
            setOrders(res.data || []);
            setMeta(res.meta || {});
        } finally {
            if (!silent) setLoading(false);
        }
    }, [q, type, statusFilter]);

    useEffect(() => {
        loadOrders();
        const interval = setInterval(() => {
            loadOrders({ silent: true });
        }, 5000);
        return () => clearInterval(interval);
    }, [loadOrders]);

    const cookingCount = useMemo(() => orders.filter((o) => ['IN_PREPARATION', 'PARTIALLY_FULFILLED'].includes(o.order_status)).length, [orders]);
    const readyCount = useMemo(() => orders.filter((o) => o.order_status === 'READY').length, [orders]);

    return (
        <>
            <Heading
                action={
                    <Button onClick={() => go('new-order')}>
                        <Icons.Plus style={{ width: 17, height: 17 }} />
                        <span>Pesanan Baru</span>
                    </Button>
                }
                eyebrow="MANAJEMEN OPERASIONAL · DATA TERHUBUNG"
                subtitle="Kelola seluruh pesanan pelanggan langsung dan katering acara."
                title="Daftar Pesanan"
            />

            <Stats>
                <Stat detail="Sesuai filter pencarian" icon={<Icons.Orders style={{ width: 22, height: 22 }} />} label="Total Pesanan" value={meta.total ?? orders.length} />
                <Stat detail="Antrean pengerjaan dapur" icon={<Icons.Kitchen style={{ width: 22, height: 22 }} />} label="Sedang Dimasak" tone="blue" value={cookingCount} />
                <Stat detail="Siap diantar atau diambil" icon={<Icons.Check style={{ width: 22, height: 22 }} />} label="Siap Disajikan" value={readyCount} />
                <Stat detail="Katering terdaftar" icon={<Icons.Catering style={{ width: 22, height: 22 }} />} label="Pesanan Katering" tone="purple" value={orders.filter((o) => o.order_type === 'CATERING').length} />
            </Stats>

            <Panel className="filters">
                <Search onChange={setQ} text="Cari nomor pesanan atau nama pelanggan..." value={q} />
                <Tabs options={['Semua', 'Langsung', 'Katering']} setValue={setType} value={type} />
                <div className="filter-pills">
                    <span style={{ fontWeight: 600 }}>Filter Status:</span>
                    {['Semua', 'DRAFT', 'CONFIRMED', 'IN_PREPARATION', 'READY', 'HANDED_OVER', 'CANCELLED'].map((st) => (
                        <button
                            key={st}
                            onClick={() => setStatusFilter(st)}
                            style={{
                                border: 'none',
                                background: statusFilter === st ? 'var(--primary-700)' : 'var(--slate-100)',
                                color: statusFilter === st ? '#fff' : 'var(--text-secondary)',
                                borderRadius: '99px',
                                padding: '5px 12px',
                                fontSize: '12px',
                                fontWeight: statusFilter === st ? 600 : 500,
                                cursor: 'pointer',
                                transition: 'all 0.15s ease',
                            }}
                            type="button"
                        >
                            {st}
                        </button>
                    ))}
                </div>
            </Panel>

            <Panel className="table-panel">
                <OrderTable orders={orders} onSelectOrder={onSelectOrder} />
                <div className="pagination">
                    <span>Menampilkan <b>{orders.length}</b> dari <b>{meta.total || orders.length}</b> pesanan</span>
                    <span>
                        <Button light onClick={() => loadOrders()} style={{ padding: '6px 12px', fontSize: 13 }}>
                            <Icons.Refresh style={{ width: 14, height: 14 }} />
                            <span>Segarkan</span>
                        </Button>
                    </span>
                </div>
            </Panel>
        </>
    );
}

// 3. KITCHEN VIEW (KDS)
function Kitchen({ onSelectOrder, showToast }) {
    const [queue, setQueue] = useState([]);
    const [loading, setLoading] = useState(true);
    const [actingId, setActingId] = useState(null);
    const [finishingId, setFinishingId] = useState(null);

    const loadQueue = useCallback(async () => {
        setLoading(true);
        try {
            const res = await api.kitchen.queue();
            setQueue(res.data || []);
        } finally {
            setLoading(false);
        }
    }, []);

    useEffect(() => {
        loadQueue();
        const interval = setInterval(loadQueue, 15000);
        return () => clearInterval(interval);
    }, [loadQueue]);

    const handleStartCooking = async (order) => {
        setActingId(order.id);
        try {
            await api.kitchen.start(order.id, order.lock_version);
            showToast(`Pesanan ${order.order_number} mulai dimasak di dapur!`);
            await loadQueue();
        } catch (err) {
            showToast(err.message, 'error');
        } finally {
            setActingId(null);
        }
    };

    const waitingCards = queue.filter((o) => o.order_status === 'CONFIRMED');
    const cookingCards = queue.filter((o) => ['IN_PREPARATION', 'PARTIALLY_FULFILLED'].includes(o.order_status));

    return (
        <>
            {finishingId && (
                <FinishCookingModal
                    onClose={() => setFinishingId(null)}
                    onSuccess={() => {
                        setFinishingId(null);
                        loadQueue();
                    }}
                    orderId={finishingId}
                    showToast={showToast}
                />
            )}
            <div className="kds">
                <div>
                    <h1 style={{ fontSize: 24, fontWeight: 700, margin: 0 }}>Sistem Tampilan Dapur (Kitchen KDS)</h1>
                    <p style={{ margin: '4px 0 0', color: 'var(--text-secondary)', fontSize: 13.5 }}>
                        Sinkronisasi langsung antrean produksi memasak makanan & katering.
                    </p>
                </div>
                <div style={{ display: 'flex', gap: 10, alignItems: 'center' }}>
                    <div className="live-pill">
                        <span className="live-dot" />
                        <span>{queue.length} Tiket Antrean</span>
                    </div>
                    <Button light onClick={loadQueue}>
                        <Icons.Refresh style={{ width: 15, height: 15 }} />
                        <span>Segarkan</span>
                    </Button>
                </div>
            </div>

            <div className="kanban">
                {/* Column 1: Menunggu */}
                <section className="menunggu">
                    <header>
                        <h2>
                            <span style={{ width: 10, height: 10, borderRadius: '50%', background: '#dc2626' }} />
                            Menunggu Masak
                            <Badge tone="red">{waitingCards.length}</Badge>
                        </h2>
                        <small style={{ color: 'var(--text-muted)' }}>Antrean Baru</small>
                    </header>
                    {waitingCards.map((c) => (
                        <article className="ticket" key={c.id}>
                            <div>
                                <span>
                                    <small>{c.order_number}</small>
                                    <b>{c.customer_name || 'Pelanggan Langsung'}</b>
                                    {c.is_late && <span style={{ display: 'block', marginTop: 4 }}><LateBadge order={c} /></span>}
                                </span>
                                <Badge tone="red">Target: {formatTime(c.target_at)}</Badge>
                            </div>
                            <ul>
                                {(c.items || []).map((it) => (
                                    <li key={it.id}>
                                        <span>{it.menu_name_snapshot}</span>
                                        <b>{it.quantity} porsi</b>
                                    </li>
                                ))}
                            </ul>
                            <div style={{ display: 'flex', gap: '8px' }}>
                                <Button
                                    disabled={actingId === c.id}
                                    onClick={() => handleStartCooking(c)}
                                    style={{ flex: 1 }}
                                >
                                    {actingId === c.id ? 'Memproses...' : '▷ Mulai Masak'}
                                </Button>
                                <Button light onClick={() => onSelectOrder(c.id)}>Detail</Button>
                            </div>
                        </article>
                    ))}
                    {waitingCards.length === 0 && (
                        <div style={{ textAlign: 'center', color: 'var(--text-muted)', marginTop: '40px' }}>
                            <Icons.Check style={{ width: 32, height: 32, margin: '0 auto 8px', opacity: 0.4 }} />
                            <p>Semua antrean sedang dimasak.</p>
                        </div>
                    )}
                </section>

                {/* Column 2: Dimasak */}
                <section className="dimasak">
                    <header>
                        <h2>
                            <span style={{ width: 10, height: 10, borderRadius: '50%', background: '#d97706' }} />
                            Sedang Dimasak
                            <Badge tone="yellow">{cookingCards.length}</Badge>
                        </h2>
                        <small style={{ color: 'var(--text-muted)' }}>Proses Dapur</small>
                    </header>
                    {cookingCards.map((c) => (
                        <article className="ticket" key={c.id}>
                            <div>
                                <span>
                                    <small>{c.order_number}</small>
                                    <b>{c.customer_name || 'Pelanggan Langsung'}</b>
                                    {c.is_late && <span style={{ display: 'block', marginTop: 4 }}><LateBadge order={c} /></span>}
                                </span>
                                <Badge tone="yellow">{formatTime(c.target_at)}</Badge>
                            </div>
                            <ul>
                                {(c.items || []).map((it) => (
                                    <li key={it.id}>
                                        <span>{it.menu_name_snapshot}</span>
                                        <Badge tone={it.fulfilled_quantity >= it.quantity ? 'green' : 'yellow'}>
                                            {it.fulfilled_quantity || 0} / {it.quantity}
                                        </Badge>
                                    </li>
                                ))}
                            </ul>
                            <div style={{ display: 'flex', gap: '8px' }}>
                                <Button
                                    disabled={actingId === c.id}
                                    onClick={() => setFinishingId(c.id)}
                                    style={{ flex: 1 }}
                                >
                                    ✓ Tandai Siap
                                </Button>
                                <Button light onClick={() => onSelectOrder(c.id)}>Detail</Button>
                            </div>
                        </article>
                    ))}
                    {cookingCards.length === 0 && (
                        <div style={{ textAlign: 'center', color: 'var(--text-muted)', marginTop: '40px' }}>
                            <Icons.Kitchen style={{ width: 32, height: 32, margin: '0 auto 8px', opacity: 0.4 }} />
                            <p>Tidak ada pesanan yang sedang dimasak saat ini.</p>
                        </div>
                    )}
                </section>

                {/* Column 3: SOP Dapur & Resep */}
                <section className="siap">
                    <header>
                        <h2>
                            <span style={{ width: 10, height: 10, borderRadius: '50%', background: '#059669' }} />
                            Panduan Resep & SOP
                        </h2>
                        <small style={{ color: 'var(--text-muted)' }}>Standar Restoran</small>
                    </header>
                    <div style={{ background: '#fff', padding: '20px', borderRadius: '14px', border: '1px solid var(--border-subtle)', boxShadow: 'var(--shadow-subtle)' }}>
                        <b style={{ color: 'var(--primary-800)', fontSize: 15, display: 'block', marginBottom: 8 }}>
                            Aturan Produksi Makanan:
                        </b>
                        <ul style={{ paddingLeft: '18px', color: 'var(--text-secondary)', fontSize: 13, lineHeight: 1.6 }}>
                            <li>Bahan dicadangkan saat pesanan dikonfirmasi. Stok fisik baru berkurang saat pemakaian dicatat.</li>
                            <li>Pastikan takaran bumbu dan porsi sesuai standar pada kartu resep.</li>
                            <li>Tandai pesanan &quot;Siap Saji&quot; agar kasir atau pramusaji dapat segera menyerahkannya ke meja pelanggan.</li>
                        </ul>
                        <div style={{ marginTop: 18 }}>
                            <Button light onClick={() => go('recipes')} style={{ width: '100%' }}>
                                <Icons.Recipes style={{ width: 16, height: 16 }} />
                                <span>Periksa Takaran Resep</span>
                            </Button>
                        </div>
                    </div>
                </section>
            </div>
        </>
    );
}

// 4. NEW ORDER VIEW (POS KASIR)
function NewOrder({ showToast, onSelectOrder }) {
    const [kind, setKind] = useState('Makan di Tempat');
    const [menus, setMenus] = useState([]);
    const [cart, setCart] = useState({});
    const [customerName, setCustomerName] = useState('');
    const [notes, setNotes] = useState('');
    const [isDelivery, setIsDelivery] = useState(false);
    const [address, setAddress] = useState('');
    const [contact, setContact] = useState('');
    const [targetAt, setTargetAt] = useState('');
    const [searchQuery, setSearchQuery] = useState('');
    const [saving, setSaving] = useState(false);

    const loadMenus = useCallback(() => api.menus.list({ active: true, per_page: 50 }).then((res) => {
        setMenus(res.data || []);
    }).catch(() => {}), []);

    useEffect(() => {
        const d = new Date(Date.now() + 25 * 60000);
        const isoLocal = new Date(d.getTime() - d.getTimezoneOffset() * 60000).toISOString().slice(0, 16);
        setTargetAt(isoLocal);

        loadMenus();
    }, [loadMenus]);

    const filteredMenus = useMemo(() => {
        if (!searchQuery.trim()) return menus;
        const q = searchQuery.toLowerCase();
        return menus.filter((m) => m.name.toLowerCase().includes(q) || m.code.toLowerCase().includes(q));
    }, [menus, searchQuery]);

    const total = useMemo(() => {
        return menus.reduce((sum, menu) => sum + (Number(menu.price || 0) * (cart[menu.id] || 0)), 0);
    }, [cart, menus]);

    const handleSaveOrder = async () => {
        const items = Object.entries(cart)
            .filter(([, qty]) => qty > 0)
            .map(([menuId, qty]) => ({
                menu_id: menuId,
                quantity: qty,
                unit_price: menus.find((menu) => menu.id === menuId)?.price,
            }));

        if (items.length === 0) {
            showToast('Pilih minimal satu menu untuk membuat pesanan!', 'error');
            return;
        }

        if (!customerName.trim()) {
            showToast('Harap isi nama pelanggan atau nomor meja!', 'error');
            return;
        }

        const needsDelivery = isDelivery && kind !== 'Makan di Tempat';
        if (needsDelivery && (!address.trim() || !contact.trim())) {
            showToast('Harap isi alamat tujuan dan kontak penerima!', 'error');
            return;
        }

        setSaving(true);
        try {
            const orderType = kind === 'Katering' ? 'CATERING' : 'DIRECT';
            const created = await api.orders.create({
                order_type: orderType,
                customer_name: customerName.trim(),
                target_at: new Date(targetAt).toISOString(),
                notes: notes.trim() || null,
                delivery: needsDelivery ? { address: address.trim(), recipient_contact: contact.trim() } : null,
                items,
            });

            const confirmed = await api.orders.confirm(created.data.id, created.data.lock_version, false);
            showToast('Pesanan berhasil dibuat dan bahan berhasil dialokasikan!');
            onSelectOrder(confirmed.data.id);
            go('orders');
        } catch (err) {
            showToast(err.message, 'error');
            loadMenus();
        } finally {
            setSaving(false);
        }
    };

    return (
        <>
            <Heading
                action={
                    <Button light onClick={() => go('orders')}>
                        <Icons.Orders style={{ width: 16, height: 16 }} />
                        <span>Lihat Semua Pesanan</span>
                    </Button>
                }
                eyebrow="POINT OF SALES (POS)"
                subtitle="Buat pesanan langsung meja, takeaway, atau katering acara."
                title="Input Pesanan Baru"
            />

            <div className="entry">
                <div>
                    <Panel className="kind">
                        <div className="panel-head">
                            <h2>Tipe Pelayanan</h2>
                            <Tabs options={['Makan di Tempat', 'Takeaway', 'Katering']} setValue={setKind} value={kind} />
                        </div>
                        <Search onChange={setSearchQuery} text="Cari menu berdasarkan nama atau kode hidangan..." value={searchQuery} />
                    </Panel>

                    <div className="food-grid">
                        {filteredMenus.map((f) => {
                            const count = cart[f.id] || 0;
                            const hasPrice = f.price != null;
                            return (
                                <article className="food-card" key={f.id}>
                                    <div className="food-badge-wrapper">
                                        <span>🍛</span>
                                        <div style={{ position: 'absolute', top: 8, right: 8 }}>
                                            <Badge tone={hasPrice ? 'green' : 'yellow'}>{hasPrice ? 'Tersedia' : 'Belum ada harga'}</Badge>
                                        </div>
                                    </div>
                                    <div>
                                        <h3>{f.name}</h3>
                                        <div className="price">{hasPrice ? rupiah(f.price) : 'Atur di Menu & Resep'}</div>
                                        <p style={{ fontSize: 12, color: 'var(--text-muted)', margin: '4px 0 0' }}>
                                            Kode: {f.code}
                                        </p>
                                    </div>
                                    <footer>
                                        <small style={{ color: 'var(--primary-700)', fontWeight: 600 }}>1 Porsi</small>
                                        <div className="stepper">
                                            <button
                                                onClick={() => setCart({ ...cart, [f.id]: Math.max(0, count - 1) })}
                                                type="button"
                                            >
                                                −
                                            </button>
                                            <span style={{ minWidth: 20, textAlign: 'center', fontWeight: 600, fontSize: 13 }}>
                                                {count}
                                            </span>
                                            <button
                                                className="plus"
                                                disabled={!hasPrice}
                                                onClick={() => setCart({ ...cart, [f.id]: count + 1 })}
                                                style={hasPrice ? undefined : { opacity: 0.4, cursor: 'not-allowed' }}
                                                type="button"
                                            >
                                                ＋
                                            </button>
                                        </div>
                                    </footer>
                                </article>
                            );
                        })}
                    </div>
                </div>

                <Panel className="receipt">
                    <div className="panel-head">
                        <h2>Ringkasan Tiket Pesanan</h2>
                        <Badge tone="mint">{kind}</Badge>
                    </div>

                    <div className="form-group" style={{ marginBottom: 12 }}>
                        <label>Nomor Meja / Nama Pelanggan *</label>
                        <input
                            className="form-control"
                            onChange={(e) => setCustomerName(e.target.value)}
                            placeholder="Contoh: Meja 04 / Sdr. Dimas"
                            value={customerName}
                        />
                    </div>

                    <div className="form-group" style={{ marginBottom: 12 }}>
                        <label>Waktu Target Penyajian *</label>
                        <input
                            className="form-control"
                            onChange={(e) => setTargetAt(e.target.value)}
                            type="datetime-local"
                            value={targetAt}
                        />
                    </div>

                    {kind !== 'Makan di Tempat' && (
                        <label style={{ display: 'flex', alignItems: 'center', gap: 10, marginBottom: 12, minHeight: 44, fontSize: 14, cursor: 'pointer' }}>
                            <input checked={isDelivery} onChange={(e) => setIsDelivery(e.target.checked)} style={{ width: 18, height: 18 }} type="checkbox" />
                            Diantar ke alamat pelanggan
                        </label>
                    )}

                    {kind !== 'Makan di Tempat' && isDelivery && (
                        <>
                            <div className="form-group" style={{ marginBottom: 12 }}>
                                <label htmlFor="new-order-address">Alamat Tujuan *</label>
                                <textarea className="form-control" id="new-order-address" maxLength={500} onChange={(e) => setAddress(e.target.value)} rows="2" value={address} />
                            </div>
                            <div className="form-group" style={{ marginBottom: 12 }}>
                                <label htmlFor="new-order-contact">Kontak Penerima *</label>
                                <input className="form-control" id="new-order-contact" maxLength={50} onChange={(e) => setContact(e.target.value)} type="tel" value={contact} />
                            </div>
                        </>
                    )}

                    <div className="form-group" style={{ marginBottom: 12 }}>
                        <label>Catatan Khusus (Dapur / Alergi)</label>
                        <textarea
                            className="form-control"
                            onChange={(e) => setNotes(e.target.value)}
                            placeholder="Contoh: Sambal dipisah, tidak pakai daun bawang..."
                            rows="2"
                            value={notes}
                        />
                    </div>

                    <div className="cart-lines">
                        {Object.values(cart).some((q) => q > 0) ? (
                            menus.map((f) => {
                                const q = cart[f.id];
                                if (!q) return null;
                                return (
                                    <div className="cart-line" key={f.id}>
                                        <span>{q}× {f.name}</span>
                                        <b>{rupiah(Number(f.price || 0) * q)}</b>
                                    </div>
                                );
                            })
                        ) : (
                            <div style={{ textAlign: 'center', padding: '30px 10px', color: 'var(--text-muted)', fontSize: 13 }}>
                                Belum ada hidangan dipilih. Silakan klik tombol ＋ pada katalog hidangan di sebelah kiri.
                            </div>
                        )}
                    </div>

                    <div className="totals">
                        <p style={{ fontSize: 16, fontWeight: 700, color: 'var(--text-primary)' }}>
                            Total Tagihan <b>{rupiah(total)}</b>
                        </p>
                    </div>

                    <Button disabled={saving} onClick={handleSaveOrder} style={{ width: '100%', marginTop: 8 }}>
                        {saving ? 'Memproses Alokasi...' : '✓ Simpan & Kunci Bahan Baku'}
                    </Button>
                </Panel>
            </div>
        </>
    );
}

// 5. CATERING VIEW
function Catering({ onSelectOrder, showToast }) {
    const [cateringOrders, setCateringOrders] = useState([]);
    const [selectedOrder, setSelectedOrder] = useState(null);
    const [loading, setLoading] = useState(true);

    const loadCatering = useCallback(async () => {
        setLoading(true);
        try {
            const res = await api.orders.list({ order_type: 'CATERING', per_page: 20 });
            const list = res.data || [];
            setCateringOrders(list);
            if (list.length > 0) {
                const detail = await api.orders.get(list[0].id);
                setSelectedOrder(detail.data);
            }
        } finally {
            setLoading(false);
        }
    }, []);

    useEffect(() => {
        loadCatering();
    }, [loadCatering]);

    const handleSelect = async (orderId) => {
        try {
            const res = await api.orders.get(orderId);
            setSelectedOrder(res.data);
        } catch (err) {
            showToast(err.message, 'error');
        }
    };

    return (
        <>
            <Heading
                action={
                    <Button onClick={() => go('new-order')}>
                        <Icons.Plus style={{ width: 17, height: 17 }} />
                        <span>Tambah Katering</span>
                    </Button>
                }
                eyebrow="MANAJEMEN KATERING & ACARA BESAR"
                subtitle="Jadwal pemesanan porsi besar, pelacakan alokasi bahan baku, dan kesiapan dapur."
                title="Jadwal Acara Katering"
            />

            <Stats>
                <Stat
                    detail="Acara terdaftar"
                    icon={<Icons.Catering style={{ width: 22, height: 22 }} />}
                    label="Total Acara"
                    value={cateringOrders.length}
                />
                <Stat
                    detail="Total porsi terpesan"
                    icon={<Icons.Orders style={{ width: 22, height: 22 }} />}
                    label="Volume Porsi"
                    value={cateringOrders.reduce((sum, o) => sum + (o.items || []).reduce((s, it) => s + Number(it.quantity), 0), 0)}
                />
                <Stat
                    detail="Kesiapan bahan di gudang"
                    icon={<Icons.Check style={{ width: 22, height: 22 }} />}
                    label="Status Alokasi"
                    value={`${cateringOrders.filter((o) => lockedAllocations(o).length > 0).length} Acara Siap`}
                />
                <Stat
                    detail="Total nilai katering"
                    icon={<Icons.TrendingUp style={{ width: 22, height: 22 }} />}
                    label="Estimasi Nilai Kontrak"
                    value={rupiah(cateringOrders.reduce((sum, o) => sum + (o.items || []).reduce((s, it) => s + (Number(it.quantity) * Number(it.unit_price || 0)), 0), 0))}
                />
            </Stats>

            <div className="catering">
                <div>
                    {cateringOrders.map((e) => {
                        const totalPortions = (e.items || []).reduce((s, it) => s + Number(it.quantity), 0);
                        const isSelected = selectedOrder?.id === e.id;
                        const badge = getStatusBadge(e.order_status);

                        return (
                            <div
                                className={`event-card ${isSelected ? 'selected' : ''}`}
                                key={e.id}
                                onClick={() => handleSelect(e.id)}
                            >
                                <div style={{ display: 'flex', justifyContent: 'space-between', alignItems: 'center', marginBottom: 8 }}>
                                    <div style={{ display: 'flex', gap: 8 }}>
                                        <Badge tone={badge.tone}>{badge.label}</Badge>
                                        <Badge tone="mint">{totalPortions} Porsi</Badge>
                                    </div>
                                    <small style={{ color: 'var(--text-muted)' }}>{formatDate(e.target_at)}</small>
                                </div>
                                <h3 style={{ fontSize: 16, fontWeight: 700, margin: '4px 0' }}>{e.customer_name}</h3>
                                <p style={{ fontSize: 13, color: 'var(--text-secondary)', margin: '4px 0 10px' }}>
                                    {(e.items || []).map((it) => `${it.quantity}x ${it.menu_name_snapshot}`).join(', ')}
                                </p>
                                <div style={{ display: 'flex', justifyContent: 'space-between', alignItems: 'center', fontSize: 12, borderTop: '1px solid var(--slate-100)', paddingTop: 8 }}>
                                    <span style={{ color: 'var(--text-muted)' }}>No: {e.order_number}</span>
                                    <b style={{ color: lockedAllocations(e).length > 0 ? 'var(--primary-700)' : 'var(--danger)' }}>
                                        {lockedAllocations(e).length > 0 ? '✓ Bahan Baku Terkunci' : '△ Perlu Alokasi'}
                                    </b>
                                </div>
                            </div>
                        );
                    })}
                </div>

                {selectedOrder && (
                    <Panel className="event-detail">
                        <div className="panel-head">
                            <div>
                                <small style={{ color: 'var(--text-muted)', fontSize: 12 }}>RINCIAN ACARA</small>
                                <h2 style={{ fontSize: 19 }}>{selectedOrder.customer_name}</h2>
                            </div>
                            <Badge tone={getStatusBadge(selectedOrder.order_status).tone}>
                                {getStatusBadge(selectedOrder.order_status).label}
                            </Badge>
                        </div>

                        <div style={{ display: 'grid', gridTemplateColumns: '1fr 1fr', gap: 12, background: 'var(--slate-50)', padding: 14, borderRadius: '12px', border: '1px solid var(--border-subtle)' }}>
                            <div>
                                <small style={{ color: 'var(--text-muted)' }}>Nomor Pesanan</small>
                                <b style={{ display: 'block', fontSize: 14 }}>{selectedOrder.order_number}</b>
                            </div>
                            <div>
                                <small style={{ color: 'var(--text-muted)' }}>Target Pengiriman</small>
                                <b style={{ display: 'block', fontSize: 14 }}>{formatDate(selectedOrder.target_at)}</b>
                            </div>
                        </div>

                        <h3 style={{ fontSize: 15, margin: '18px 0 8px' }}>Daftar Porsi & Menu</h3>
                        <div style={{ display: 'flex', flexDirection: 'column', gap: 6 }}>
                            {(selectedOrder.items || []).map((it) => (
                                <div key={it.id} style={{ display: 'flex', justifyContent: 'space-between', padding: '10px 12px', background: '#ffffff', border: '1px solid var(--border-subtle)', borderRadius: 8, fontSize: 13.5 }}>
                                    <span>{it.menu_name_snapshot}</span>
                                    <b>{it.quantity} porsi ({rupiah(Number(it.quantity) * Number(it.unit_price || 0))})</b>
                                </div>
                            ))}
                        </div>

                        <h3 style={{ fontSize: 15, margin: '18px 0 8px' }}>Status Alokasi Bahan Baku Gudang</h3>
                        {lockedAllocations(selectedOrder).length > 0 ? (
                            <div style={{ display: 'flex', flexDirection: 'column', gap: 6 }}>
                                {lockedAllocations(selectedOrder).map((al) => (
                                    <div key={al.id} style={{ display: 'flex', justifyContent: 'space-between', padding: '9px 12px', background: 'var(--primary-50)', border: '1px solid var(--primary-100)', borderRadius: 8, fontSize: 13, color: 'var(--primary-800)' }}>
                                        <span>✓ {al.ingredient?.name || 'Bahan'}</span>
                                        <b>{Number(al.allocated_quantity)} {al.ingredient?.base_unit?.code}</b>
                                    </div>
                                ))}
                            </div>
                        ) : (
                            <p style={{ color: 'var(--danger)', fontSize: 13 }}>ⓘ Belum ada alokasi bahan baku tercatat.</p>
                        )}

                        <div style={{ marginTop: '20px', display: 'flex', gap: '8px' }}>
                            <Button onClick={() => onSelectOrder(selectedOrder.id)}>
                                Buka Detail & Proses Status
                            </Button>
                            <Button light onClick={() => go('inventory')}>
                                Cek Stok Gudang
                            </Button>
                        </div>
                    </Panel>
                )}
            </div>
        </>
    );
}

// 6. INVENTORY VIEW
function Inventory({ showToast }) {
    const [balances, setBalances] = useState([]);
    const [search, setSearch] = useState('');
    const [loading, setLoading] = useState(true);
    const [showIngredientModal, setShowIngredientModal] = useState(false);
    const [showUnitModal, setShowUnitModal] = useState(false);
    const [editingIngredient, setEditingIngredient] = useState(null);
    const [deletingId, setDeletingId] = useState(null);

    const deleteIngredient = async (ingredient) => {
        if (!window.confirm(`Hapus ${ingredient.name} dari daftar bahan aktif? Riwayat stok dan transaksi tetap disimpan.`)) return;
        setDeletingId(ingredient.id);
        try {
            await api.ingredients.delete(ingredient.id);
            showToast('Bahan baku dihapus dari daftar aktif.');
            await loadBalances();
        } catch (err) {
            showToast(err.message, 'error');
        } finally {
            setDeletingId(null);
        }
    };

    const loadBalances = useCallback(async () => {
        setLoading(true);
        try {
            const res = await api.inventory.balances({ q: search });
            setBalances(res.data || []);
        } finally {
            setLoading(false);
        }
    }, [search]);

    useEffect(() => {
        loadBalances();
    }, [loadBalances]);

    const criticalCount = useMemo(() => balances.filter((b) => Number(b.available_quantity) <= 5).length, [balances]);
    const totalAllocated = useMemo(() => balances.reduce((s, b) => s + Number(b.allocated_quantity || 0), 0), [balances]);

    return (
        <>
            <Heading
                action={
                    <div style={{ display: 'flex', flexWrap: 'wrap', gap: '8px' }}>
                        <Button light onClick={() => setShowUnitModal(true)}>Tambah Satuan</Button>
                        <Button onClick={() => setShowIngredientModal(true)}>Tambah Bahan Baku</Button>
                    </div>
                }
                eyebrow="LEDGER PERSEDIAAN & GUDANG"
                subtitle="Pantau stok fisik real-time, kuantitas teralokasi ke pesanan, dan sisa bahan bebas."
                title="Bahan Baku & Persediaan"
            />

            <Stats>
                <Stat icon={<Icons.Inventory style={{ width: 22, height: 22 }} />} label="Total Bahan Aktif" value={balances.length} />
                <Stat icon={<Icons.AlertTriangle style={{ width: 22, height: 22 }} />} label="Stok Menipis / Kritis" tone={criticalCount > 0 ? 'red' : ''} value={criticalCount} />
                <Stat icon={<Icons.Orders style={{ width: 22, height: 22 }} />} label="Dialokasikan Pesanan" value={`${formatQty(totalAllocated)} Unit`} />
                <Stat icon={<Icons.Check style={{ width: 22, height: 22 }} />} label="Status Buku Besar" value="Tervalidasi" />
            </Stats>

            <Panel>
                <div className="panel-head">
                    <h2>Daftar Bahan Baku & Ketersediaan</h2>
                    <Search onChange={setSearch} text="Cari bahan baku..." value={search} />
                </div>
                <div className="table-wrap">
                    <table>
                        <thead>
                            <tr>
                                <th>Kode Bahan</th>
                                <th>Nama Bahan</th>
                                <th>Satuan</th>
                                <th>Stok Fisik Gudang</th>
                                <th>Dialokasikan Pesanan</th>
                                <th>Tersedia Bebas</th>
                                <th>Kondisi</th>
                                <th>Aksi</th>
                            </tr>
                        </thead>
                        <tbody>
                            {balances.map((x) => {
                                const physical = formatQty(x.physical_quantity);
                                const allocated = formatQty(x.allocated_quantity);
                                const available = formatQty(x.available_quantity);
                                const unitCode = x.base_unit?.code || '';

                                let statusLabel = 'Aman';
                                let statusTone = 'green';
                                if (available <= 0) {
                                    statusLabel = 'Kritis';
                                    statusTone = 'red';
                                } else if (available < 10) {
                                    statusLabel = 'Menipis';
                                    statusTone = 'yellow';
                                }

                                return (
                                    <tr key={x.id}>
                                        <td className="id"><b>{x.code}</b></td>
                                        <td><b style={{ fontSize: 14 }}>{x.name}</b></td>
                                        <td><Badge tone="gray">{unitCode}</Badge></td>
                                        <td>{physical} {unitCode}</td>
                                        <td>{allocated} {unitCode}</td>
                                        <td><b style={{ color: available > 0 ? 'var(--primary-700)' : 'var(--danger)', fontSize: 14.5 }}>{available} {unitCode}</b></td>
                                        <td><Badge tone={statusTone}>{statusLabel}</Badge></td>
                                        <td><div style={{ display: 'flex', gap: 8 }}>
                                            <Button light disabled={deletingId === x.id} onClick={() => setEditingIngredient(x)} aria-label={`Edit ${x.name}`}>Edit</Button>
                                            <Button light disabled={deletingId === x.id} onClick={() => deleteIngredient(x)} aria-label={`Hapus ${x.name}`}>{deletingId === x.id ? 'Menghapus...' : 'Hapus'}</Button>
                                        </div></td>
                                    </tr>
                                );
                            })}
                        </tbody>
                    </table>
                </div>
            </Panel>

            {(showIngredientModal || editingIngredient) && <CreateIngredientModal ingredient={editingIngredient} existingIngredients={balances} onClose={() => { setShowIngredientModal(false); setEditingIngredient(null); }} onSuccess={() => { setShowIngredientModal(false); setEditingIngredient(null); loadBalances(); }} showToast={showToast} />}
            {showUnitModal && <CreateUnitModal onClose={() => setShowUnitModal(false)} showToast={showToast} />}
        </>
    );
}

// Receipt Modal
function CreateUnitModal({ onClose, showToast }) {
    const [name, setName] = useState('');
    const [code, setCode] = useState('');
    const [dimension, setDimension] = useState('MASS');
    const [saving, setSaving] = useState(false);
    const [error, setError] = useState('');
    const handleSubmit = async (event) => {
        event.preventDefault();
        if (!name.trim() || !code.trim()) { setError('Nama dan kode satuan wajib diisi.'); return; }
        setSaving(true);
        setError('');
        try {
            await api.units.create({ name: name.trim(), code: code.trim(), dimension, decimal_places: 3, active: true });
            showToast('Satuan berhasil ditambahkan.');
            onClose();
        } catch (err) {
            setError(err.message);
        } finally {
            setSaving(false);
        }
    };
    return <Modal title="Tambah Satuan" onClose={onClose}>
        <form onSubmit={handleSubmit} style={{ display: 'grid', gap: 16 }}>
            {error && <p role="alert">{error}</p>}
            <div className="form-group"><label htmlFor="new-unit-name">Nama Satuan</label><input id="new-unit-name" autoFocus className="form-control" maxLength={120} value={name} onChange={(event) => setName(event.target.value)} placeholder="Contoh: Kilogram atau Porsi" /></div>
            <div className="form-group"><label htmlFor="new-unit-code">Kode Satuan (maksimal 3 huruf dan 3 angka)</label><input id="new-unit-code" className="form-control" maxLength={6} value={code} onChange={(event) => setCode(event.target.value)} placeholder="Contoh: KG, BKS, atau UNT001" /></div>
            <div className="form-group"><label htmlFor="new-unit-dimension">Jenis Satuan</label><select id="new-unit-dimension" className="form-control" value={dimension} onChange={(event) => setDimension(event.target.value)}>
                <option value="MASS">Berat</option><option value="VOLUME">Volume</option><option value="COUNT">Jumlah</option><option value="LENGTH">Panjang</option><option value="OTHER">Lainnya</option>
            </select></div>
            <div style={{ display: 'flex', justifyContent: 'flex-end', gap: 10 }}><Button light onClick={onClose}>Batal</Button><Button type="submit" disabled={saving}>{saving ? 'Menyimpan...' : 'Simpan Satuan'}</Button></div>
        </form>
    </Modal>;
}

const INGREDIENT_MODE_EXISTING = 'Bahan Sudah Ada';
const INGREDIENT_MODE_NEW = 'Bahan Baru';

function CreateIngredientModal({ ingredient = null, existingIngredients = [], onClose, onSuccess, showToast }) {
    const [mode, setMode] = useState(!ingredient && existingIngredients.length ? INGREDIENT_MODE_EXISTING : INGREDIENT_MODE_NEW);
    const [existingId, setExistingId] = useState('');
    const [name, setName] = useState(ingredient?.name || '');
    const [quantity, setQuantity] = useState(ingredient ? String(ingredient.physical_quantity) : '');
    const [unitId, setUnitId] = useState(ingredient?.base_unit_id || '');
    const [units, setUnits] = useState([]);
    const [loading, setLoading] = useState(true);
    const [saving, setSaving] = useState(false);
    const [error, setError] = useState('');
    useEffect(() => {
        if (ingredient) {
            setUnits([{ ...ingredient.base_unit, id: ingredient.base_unit_id }]);
            setLoading(false);
            return;
        }
        let cancelled = false;
        const loadUnits = async () => {
            const rows = [];
            let page = 1;
            let response;
            do {
                response = await api.units.list({ active: 1, per_page: 100, page });
                rows.push(...(response.data || []));
                page += 1;
            } while (response.meta?.last_page >= page);
            if (!cancelled) setUnits(rows);
        };
        loadUnits().catch((err) => { if (!cancelled) setError(err.message); }).finally(() => { if (!cancelled) setLoading(false); });
        return () => { cancelled = true; };
    }, [ingredient]);
    const isRestock = !ingredient && mode === INGREDIENT_MODE_EXISTING;
    const selectedExisting = existingIngredients.find((item) => item.id === existingId);
    const handleRestock = async () => {
        if (!selectedExisting) { setError('Pilih bahan baku yang akan ditambah stoknya.'); return; }
        if (!quantity.trim() || !Number.isFinite(Number(quantity)) || Number(quantity) <= 0) { setError('Jumlah tambahan wajib diisi dan harus lebih dari 0.'); return; }
        setSaving(true);
        setError('');
        try {
            await api.inventory.receipt({
                ingredient_id: selectedExisting.id,
                source_quantity: Number(quantity),
                source_unit_id: selectedExisting.base_unit_id,
                reason: 'Penambahan stok dari form Bahan Baku',
            });
            showToast(`Stok ${selectedExisting.name} bertambah ${Number(quantity)} ${selectedExisting.base_unit?.code || ''}.`);
            onSuccess();
        } catch (err) {
            setError(err.message);
        } finally {
            setSaving(false);
        }
    };
    const handleSubmit = async (event) => {
        event.preventDefault();
        if (isRestock) { await handleRestock(); return; }
        if (!name.trim() || !unitId) { setError('Nama bahan dan satuan dasar wajib diisi.'); return; }
        if (!quantity.trim() || !Number.isFinite(Number(quantity)) || Number(quantity) < 0) { setError('Jumlah stok awal wajib diisi dan tidak boleh negatif.'); return; }
        setSaving(true);
        setError('');
        try {
            if (ingredient) {
                await api.ingredients.update(ingredient.id, { name: name.trim(), physical_quantity: Number(quantity) });
            } else {
                await api.ingredients.create({ name: name.trim(), base_unit_id: unitId, initial_quantity: Number(quantity), active: true });
            }
            showToast(ingredient ? 'Bahan baku berhasil diperbarui.' : 'Bahan baku ditambahkan dan tersedia untuk resep.');
            onSuccess();
        } catch (err) {
            setError(err.message);
        } finally {
            setSaving(false);
        }
    };
    return <Modal title={ingredient ? 'Edit Bahan Baku' : 'Tambah Bahan Baku'} onClose={onClose}>
        <form onSubmit={handleSubmit} style={{ display: 'grid', gap: 16 }}>
            {!ingredient && existingIngredients.length > 0 && <Tabs options={[INGREDIENT_MODE_EXISTING, INGREDIENT_MODE_NEW]} setValue={(value) => { setMode(value); setError(''); setQuantity(''); }} value={mode} />}
            {isRestock ? <>
                <p>Pilih bahan yang sudah terdaftar, lalu masukkan jumlah yang ditambahkan. Stok tercatat sebagai penerimaan barang.</p>
                {error && <p role="alert">{error}</p>}
                <div className="form-group"><label htmlFor="restock-ingredient">Bahan Baku</label><select id="restock-ingredient" autoFocus className="form-control" value={existingId} onChange={(event) => setExistingId(event.target.value)}>
                    <option value="">Pilih bahan baku</option>{existingIngredients.map((item) => <option key={item.id} value={item.id}>{item.name} ({item.code}) · tersedia {formatQty(item.available_quantity)} {item.base_unit?.code || ''}</option>)}
                </select></div>
                <div className="form-group"><label htmlFor="restock-quantity">Jumlah Tambahan{selectedExisting ? ` (${selectedExisting.base_unit?.code || ''})` : ''}</label><input id="restock-quantity" className="form-control" type="number" min="0" step={10 ** -(selectedExisting?.base_unit?.decimal_places ?? 3)} value={quantity} onChange={(event) => setQuantity(event.target.value)} /></div>
                {selectedExisting && Number(quantity) > 0 && <p role="status">Tersedia bebas: {formatQty(selectedExisting.available_quantity)} → <b>{formatQty(Number(selectedExisting.available_quantity || 0) + Number(quantity))} {selectedExisting.base_unit?.code || ''}</b>. Stok fisik gudang: {formatQty(selectedExisting.physical_quantity)} → {formatQty(Number(selectedExisting.physical_quantity || 0) + Number(quantity))} {selectedExisting.base_unit?.code || ''} (termasuk {formatQty(selectedExisting.allocated_quantity)} {selectedExisting.base_unit?.code || ''} yang sudah dialokasikan ke pesanan).</p>}
                <div style={{ display: 'flex', justifyContent: 'flex-end', gap: 10 }}><Button light onClick={onClose}>Batal</Button><Button type="submit" disabled={saving}>{saving ? 'Menyimpan...' : 'Tambah Stok'}</Button></div>
            </> : <>
            <p>{ingredient ? `Kode: ${ingredient.code}. Satuan dasar tetap agar riwayat stok konsisten.` : 'Kode bahan dibuat otomatis. Masukkan jumlah stok awal sesuai satuan dasar.'}</p>
            {error && <p role="alert">{error}</p>}
            {loading && <p role="status">Memuat satuan...</p>}
            {!loading && !units.length && <p>Belum ada satuan. Tutup form ini, lalu pilih Tambah Satuan.</p>}
            <div className="form-group"><label htmlFor="new-ingredient-name">Nama Bahan Baku</label><input id="new-ingredient-name" autoFocus className="form-control" maxLength={120} value={name} onChange={(event) => setName(event.target.value)} placeholder="Contoh: Daging Ayam" /></div>
            <div className="form-group"><label htmlFor="new-ingredient-unit">Satuan Dasar</label><select id="new-ingredient-unit" disabled={loading || !!ingredient} className="form-control" value={unitId} onChange={(event) => setUnitId(event.target.value)}>
                <option value="">{loading ? 'Memuat satuan...' : 'Pilih satuan'}</option>{units.map((unit) => <option key={unit.id} value={unit.id}>{unit.name} ({unit.code})</option>)}
            </select></div>
            <div className="form-group"><label htmlFor="new-ingredient-quantity">{ingredient ? 'Jumlah Stok Fisik' : 'Jumlah Stok Awal'}{unitId ? ` (${units.find((unit) => unit.id === unitId)?.code || ''})` : ''}</label><input id="new-ingredient-quantity" className="form-control" type="number" min={ingredient?.allocated_quantity || 0} step={10 ** -(units.find((unit) => unit.id === unitId)?.decimal_places ?? 3)} value={quantity} onChange={(event) => setQuantity(event.target.value)} /></div>
            <div style={{ display: 'flex', justifyContent: 'flex-end', gap: 10 }}><Button light onClick={onClose}>Batal</Button><Button type="submit" disabled={saving || loading || !units.length}>{saving ? 'Menyimpan...' : 'Simpan Bahan Baku'}</Button></div>
            </>}
        </form>
    </Modal>;
}


// 7. RECIPES VIEW
function MenuPriceForm({ menu, onSaved, showToast }) {
    const [price, setPrice] = useState(menu.price ?? '');
    const [saving, setSaving] = useState(false);

    const handleSubmit = async (e) => {
        e.preventDefault();
        setSaving(true);
        try {
            const res = await api.menus.update(menu.id, { price: Number(price) });
            onSaved(res.data);
            showToast('Harga menu tersimpan. Pesanan lama tetap memakai harga sebelumnya.');
        } catch (err) {
            showToast(err.message, 'error');
        } finally {
            setSaving(false);
        }
    };

    return (
        <form onSubmit={handleSubmit} style={{ display: 'flex', alignItems: 'flex-end', gap: 12, marginBottom: 16 }}>
            <div className="form-group" style={{ flex: 1 }}>
                <label htmlFor="menu-price">Harga per Porsi (Rp)</label>
                <input className="form-control" id="menu-price" inputMode="numeric" max="100000000" min="1" onChange={(e) => setPrice(e.target.value)} placeholder="Belum diatur" required step="1" type="number" value={price} />
            </div>
            <Button disabled={saving || Number(price) === Number(menu.price ?? 0)} type="submit">{saving ? 'Menyimpan...' : 'Simpan Harga'}</Button>
        </form>
    );
}

function Recipes({ showToast, user }) {
    const [menus, setMenus] = useState([]);
    const [selectedMenu, setSelectedMenu] = useState(null);
    const [recipeVersions, setRecipeVersions] = useState([]);
    const [loading, setLoading] = useState(true);
    const [showCreateModal, setShowCreateModal] = useState(false);
    const [showRecipeModal, setShowRecipeModal] = useState(false);
    const [recipesLoading, setRecipesLoading] = useState(false);
    const [activating, setActivating] = useState(false);

    const loadMenus = useCallback(async () => {
        setLoading(true);
        try {
            const res = await api.menus.list({ per_page: 50 });
            const list = res.data || [];
            setMenus(list);
            if (list.length > 0) {
                setSelectedMenu(list[0]);
            }
        } catch (err) {
            showToast(err.message, 'error');
        } finally {
            setLoading(false);
        }
    }, [showToast]);

    useEffect(() => {
        loadMenus();
    }, [loadMenus]);

    useEffect(() => {
        if (!selectedMenu) return;
        setRecipesLoading(true);
        setRecipeVersions([]);
        let cancelled = false;
        api.menus.recipes(selectedMenu.id).then((res) => {
            if (!cancelled) setRecipeVersions(res.data || []);
        }).catch((err) => {
            if (!cancelled) showToast(err.message, 'error');
        }).finally(() => {
            if (!cancelled) setRecipesLoading(false);
        });
        return () => { cancelled = true; };
    }, [selectedMenu, showToast]);

    const activeVersion = recipeVersions[0];

    const activateRecipe = async () => {
        setActivating(true);
        try {
            const res = await api.menus.activateRecipe(selectedMenu.id, activeVersion.id);
            setRecipeVersions((versions) => versions.map((version) => version.id === res.data.id ? res.data : { ...version, active: false }));
            showToast('Resep berhasil diaktifkan.');
        } catch (err) {
            showToast(err.message, 'error');
        } finally {
            setActivating(false);
        }
    };

    return (
        <>
            <Heading
                action={
                    <Button onClick={() => setShowCreateModal(true)}>
                        <Icons.Plus style={{ width: 17, height: 17 }} />
                        <span>Tambah Menu Baru</span>
                    </Button>
                }
                eyebrow="STANDARISASI MENU & RESEP"
                subtitle="Kelola takaran gramasi bahan baku yang otomatis dialokasikan saat pemesanan."
                title="Manajemen Resep & Komposisi"
            />

            <div className="policy">
                <Icons.Recipes style={{ width: 24, height: 24, color: 'var(--primary-700)', flexShrink: 0, marginTop: 2 }} />
                <div>
                    <h3 style={{ fontSize: 16, fontWeight: 700, margin: '0 0 4px', color: 'var(--primary-900)' }}>
                        Kebijakan Riwayat Resep & Keamanan Pesanan
                    </h3>
                    <p style={{ margin: 0, fontSize: 13.5, color: 'var(--text-secondary)' }}>
                        Setiap pesanan mengunci versi resep saat transaksi terjadi. Perubahan takaran di masa depan tidak akan merusak riwayat transaksi lama.
                    </p>
                </div>
            </div>

            <div className="recipes">
                <section>
                    <div className="panel-head">
                        <h2>Daftar Hidangan Restoran ({menus.length})</h2>
                    </div>
                    <Panel style={{ padding: '12px' }}>
                        {menus.map((m) => {
                            const isSelected = selectedMenu?.id === m.id;
                            return (
                                <button
                                    key={m.id}
                                    onClick={() => setSelectedMenu(m)}
                                    style={{
                                        width: '100%',
                                        display: 'flex',
                                        alignItems: 'center',
                                        gap: 14,
                                        padding: '14px 16px',
                                        borderRadius: '10px',
                                        border: isSelected ? '1px solid var(--primary-500)' : '1px solid transparent',
                                        background: isSelected ? 'var(--primary-50)' : 'transparent',
                                        cursor: 'pointer',
                                        textAlign: 'left',
                                        marginBottom: 6,
                                        transition: 'all 0.15s ease',
                                    }}
                                    type="button"
                                >
                                    <div style={{ fontSize: 24 }}>🍛</div>
                                    <div style={{ flex: 1 }}>
                                        <b style={{ color: isSelected ? 'var(--primary-800)' : 'var(--text-primary)', fontSize: 14.5 }}>{m.name}</b>
                                        <div style={{ fontSize: 12, color: 'var(--text-muted)' }}>Kode: {m.code} · {m.price != null ? rupiah(m.price) : 'Harga belum diatur'}</div>
                                    </div>
                                    <Badge tone={m.active ? 'mint' : 'gray'}>{m.active ? 'Aktif' : 'Non-aktif'}</Badge>
                                </button>
                            );
                        })}
                    </Panel>
                </section>

                <section>
                    <div className="panel-head" style={{ flexWrap: 'wrap', gap: 10 }}>
                        <h2>Komposisi Resep: {selectedMenu?.name || 'Pilih Menu'}</h2>
                        <Button disabled={!selectedMenu || recipesLoading || activating} onClick={() => setShowRecipeModal(true)}>Tambah Resep</Button>
                    </div>
                    <Panel style={{ marginTop: 12 }}>
                        {selectedMenu && hasRole(user, ['OWNER_ADMIN']) && (
                            <MenuPriceForm
                                key={selectedMenu.id}
                                menu={selectedMenu}
                                onSaved={(saved) => {
                                    setMenus((list) => list.map((menu) => menu.id === saved.id ? saved : menu));
                                    setSelectedMenu((current) => current?.id === saved.id ? saved : current);
                                }}
                                showToast={showToast}
                            />
                        )}
                        <div style={{ display: 'grid', gridTemplateColumns: '1fr 1fr', gap: 12, marginBottom: 16 }}>
                            <div className="form-group">
                                <label>Hasil Takaran (Yield)</label>
                                <input className="form-control" readOnly value={activeVersion ? `${activeVersion.yield_quantity} ${activeVersion.yield_unit?.name || ''}` : 'Belum ada resep'} />
                            </div>
                            <div className="form-group">
                                <label>Tipe Takaran</label>
                                <input className="form-control" readOnly value={activeVersion?.recipe_type || 'Belum ada resep'} />
                            </div>
                        </div>

                        <h3 style={{ fontSize: 15, margin: '14px 0 10px', display: 'flex', justifyContent: 'space-between' }}>
                            <span>{activeVersion ? `Komposisi Bahan Baku (Versi ${activeVersion.version_no})` : 'Komposisi Bahan Baku'}</span>
                            {activeVersion && <Badge tone={activeVersion.active ? 'mint' : 'gray'}>{activeVersion.active ? 'Resep Aktif' : 'Belum Aktif'}</Badge>}
                        </h3>

                        {recipesLoading && <p role="status">Memuat resep...</p>}
                        {activeVersion && !activeVersion.active && <Button disabled={activating} onClick={activateRecipe}>{activating ? 'Mengaktifkan...' : 'Aktifkan Resep'}</Button>}

                        {activeVersion?.items?.map((it) => (
                            <div className="recipe-ingredient-row" key={it.id}>
                                <b>{it.ingredient?.name || 'Bahan'}</b>
                                <input className="form-control" readOnly style={{ padding: '6px 10px', textAlign: 'right' }} value={it.quantity} />
                                <span style={{ color: 'var(--text-muted)', fontSize: 12.5 }}>{it.unit?.code || it.unit?.name}</span>
                                <span style={{ textAlign: 'center' }}>🔒</span>
                            </div>
                        ))}

                        {(!activeVersion || !activeVersion.items?.length) && (
                            <div style={{ textAlign: 'center', padding: '30px', color: 'var(--text-muted)', fontSize: 13 }}>
                                Belum ada rincian bahan pada resep aktif ini.
                            </div>
                        )}
                    </Panel>
                </section>
            </div>

            {showCreateModal && (
                <CreateMenuModal
                    onClose={() => setShowCreateModal(false)}
                    onSuccess={() => { setShowCreateModal(false); loadMenus(); }}
                    showToast={showToast}
                />
            )}
            {showRecipeModal && selectedMenu && (
                <CreateRecipeModal
                    menu={selectedMenu}
                    onClose={() => setShowRecipeModal(false)}
                    onSuccess={(version) => {
                        setRecipeVersions((versions) => [version, ...versions]);
                        setShowRecipeModal(false);
                    }}
                    showToast={showToast}
                />
            )}
        </>
    );
}

// Create Menu Modal
function CreateRecipeModal({ menu, onClose, onSuccess, showToast }) {
    const [ingredients, setIngredients] = useState([]);
    const [units, setUnits] = useState([]);
    const [loading, setLoading] = useState(true);
    const [error, setError] = useState('');
    const [saving, setSaving] = useState(false);
    const [recipeType, setRecipeType] = useState('PER_PORTION');
    const [yieldQuantity, setYieldQuantity] = useState('1');
    const [yieldUnitId, setYieldUnitId] = useState('');
    const [items, setItems] = useState([{ ingredient_id: '', quantity: '' }]);

    useEffect(() => {
        let cancelled = false;
        const loadAll = async (list) => {
            const rows = [];
            let page = 1;
            let response;
            do {
                response = await list({ active: 1, per_page: 100, page });
                rows.push(...(response.data || []));
                page += 1;
            } while (response.meta?.last_page >= page);
            return rows;
        };
        Promise.all([loadAll(api.ingredients.list), loadAll(api.units.list)]).then(([ingredientList, unitList]) => {
            if (cancelled) return;
            setIngredients(ingredientList);
            setUnits(unitList);
            setYieldUnitId(unitList.find((unit) => unit.dimension === 'COUNT')?.id || unitList[0]?.id || '');
        }).catch((err) => {
            if (!cancelled) setError(err.message);
        }).finally(() => {
            if (!cancelled) setLoading(false);
        });
        return () => { cancelled = true; };
    }, []);

    const updateItem = (index, values) => setItems((rows) => rows.map((row, rowIndex) => rowIndex === index ? { ...row, ...values } : row));
    const handleSubmit = async (event) => {
        event.preventDefault();
        if (!Number.isFinite(Number(yieldQuantity)) || !(Number(yieldQuantity) > 0)) {
            setError('Jumlah hasil harus lebih dari nol. Untuk satu porsi, isi 1.');
            document.getElementById('recipe-yield')?.focus();
            return;
        }
        if (!yieldUnitId || items.some((item) => !item.ingredient_id || !Number.isFinite(Number(item.quantity)) || !(Number(item.quantity) > 0))) {
            setError('Pilih bahan dan satuan hasil, lalu isi semua jumlah lebih dari nol.');
            return;
        }
        if (new Set(items.map((item) => item.ingredient_id)).size !== items.length) {
            setError('Bahan yang sama cukup ditambahkan sekali.');
            return;
        }
        setSaving(true);
        setError('');
        try {
            const response = await api.menus.createRecipe(menu.id, {
                recipe_type: recipeType,
                yield_quantity: Number(yieldQuantity),
                yield_unit_id: yieldUnitId,
                items: items.map((item) => ({ ...item, quantity: Number(item.quantity), unit_id: ingredients.find((ingredient) => ingredient.id === item.ingredient_id).base_unit_id })),
            });
            showToast('Resep disimpan. Aktifkan resep agar digunakan untuk pesanan.');
            onSuccess(response.data);
        } catch (err) {
            setError(err.message);
        } finally {
            setSaving(false);
        }
    };

    return (
        <Modal title={`Tambah Resep: ${menu.name}`} onClose={onClose}>
            {loading ? <p role="status">Memuat bahan dan satuan...</p> : (
                <form onSubmit={handleSubmit} style={{ display: 'grid', gap: 16 }}>
                    {(!ingredients.length || !units.length) && <p>Bahan baku dan satuan belum tersedia. Tambahkan data bahan baku dan satuan terlebih dahulu.</p>}
                    <div className="form-group">
                        <label htmlFor="recipe-type">Tipe Takaran</label>
                        <select id="recipe-type" autoFocus className="form-control" value={recipeType} onChange={(event) => setRecipeType(event.target.value)}>
                            <option value="PER_PORTION">Per porsi</option>
                            <option value="PER_BATCH">Per sekali masak</option>
                        </select>
                    </div>
                    <div className="form-group">
                        <label htmlFor="recipe-yield">Jumlah Hasil</label>
                        <input id="recipe-yield" className="form-control" type="number" min="0" step="any" aria-describedby="recipe-yield-help" value={yieldQuantity} onChange={(event) => setYieldQuantity(event.target.value)} />
                        <small id="recipe-yield-help">Isi 1 untuk satu porsi. Untuk sekali masak, isi jumlah hasil masakan. Jumlah harus lebih dari nol.</small>
                    </div>
                    <div className="form-group">
                        <label htmlFor="recipe-yield-unit">Satuan Hasil</label>
                        <select id="recipe-yield-unit" className="form-control" value={yieldUnitId} onChange={(event) => setYieldUnitId(event.target.value)}>
                            <option value="">Pilih satuan</option>
                            {units.map((unit) => <option key={unit.id} value={unit.id}>{unit.name} ({unit.code})</option>)}
                        </select>
                    </div>
                    {items.map((item, index) => {
                        const ingredient = ingredients.find((row) => row.id === item.ingredient_id);
                        return <fieldset key={index} style={{ border: 0, padding: 0, minWidth: 0, display: 'grid', gap: 10 }}>
                            <legend>Bahan {index + 1}</legend>
                            <label htmlFor={`recipe-ingredient-${index}`}>Bahan Baku</label>
                            <select id={`recipe-ingredient-${index}`} className="form-control" value={item.ingredient_id} onChange={(event) => updateItem(index, { ingredient_id: event.target.value })}>
                                <option value="">Pilih bahan</option>
                                {ingredients.map((row) => <option key={row.id} value={row.id}>{row.name}</option>)}
                            </select>
                            <label htmlFor={`recipe-quantity-${index}`}>Jumlah{ingredient ? ` (${ingredient.base_unit?.code || ingredient.base_unit?.name || ''})` : ''}</label>
                            <input id={`recipe-quantity-${index}`} className="form-control" type="number" min="0" step="any" value={item.quantity} onChange={(event) => updateItem(index, { quantity: event.target.value })} />
                            {items.length > 1 && <Button light disabled={saving} onClick={() => setItems((rows) => rows.filter((_, rowIndex) => rowIndex !== index))}>Hapus Bahan {index + 1}</Button>}
                        </fieldset>;
                    })}
                    <Button light disabled={saving || !ingredients.length} onClick={() => setItems((rows) => [...rows, { ingredient_id: '', quantity: '' }])}>Tambah Bahan</Button>
                    {error && <p role="alert">{error}</p>}
                    <div style={{ display: 'flex', justifyContent: 'flex-end', flexWrap: 'wrap', gap: 10 }}>
                        <Button light onClick={onClose}>Batal</Button>
                        <Button type="submit" disabled={saving || !ingredients.length || !units.length}>{saving ? 'Menyimpan...' : 'Simpan Resep'}</Button>
                    </div>
                </form>
            )}
        </Modal>
    );
}

function CreateMenuModal({ onClose, onSuccess, showToast }) {
    const [name, setName] = useState('');
    const [price, setPrice] = useState('');
    const [saving, setSaving] = useState(false);

    const handleSubmit = async (e) => {
        e.preventDefault();
        if (!name.trim()) {
            showToast('Nama hidangan wajib diisi!', 'error');
            return;
        }

        setSaving(true);
        try {
            await api.menus.create({
                name: name.trim(),
                price: Number(price),
                active: true,
            });
            showToast('Menu baru berhasil ditambahkan!');
            onSuccess();
        } catch (err) {
            showToast(err.message, 'error');
        } finally {
            setSaving(false);
        }
    };

    return (
        <Modal onClose={onClose} title="Tambah Menu Hidangan Baru">
            <form onSubmit={handleSubmit} style={{ display: 'grid', gap: '16px' }}>
                <p>Kode menu dibuat otomatis saat menu disimpan.</p>

                <div className="form-group">
                    <label htmlFor="new-menu-name">Nama Hidangan *</label>
                    <input
                        id="new-menu-name"
                        autoFocus
                        className="form-control"
                        maxLength={120}
                        onChange={(e) => setName(e.target.value)}
                        placeholder="Contoh: Nasi Liwet Sunda Komplit"
                        value={name}
                    />
                </div>

                <div className="form-group">
                    <label htmlFor="new-menu-price">Harga per Porsi (Rp) *</label>
                    <input className="form-control" id="new-menu-price" inputMode="numeric" max="100000000" min="1" onChange={(e) => setPrice(e.target.value)} placeholder="Contoh: 28000" required step="1" type="number" value={price} />
                </div>

                <div style={{ display: 'flex', justifyContent: 'flex-end', gap: '10px', marginTop: '10px' }}>
                    <Button light onClick={onClose}>Batal</Button>
                    <Button disabled={saving} type="submit">
                        {saving ? 'Menyimpan...' : '✓ Simpan Menu'}
                    </Button>
                </div>
            </form>
        </Modal>
    );
}

// 8. REPORTS VIEW
function Reports({ onSelectOrder }) {
    const [data, setData] = useState(null);
    const [orders, setOrders] = useState([]);
    const [loading, setLoading] = useState(true);

    useEffect(() => {
        setLoading(true);
        Promise.all([
            api.reports.operations().catch(() => null),
            api.orders.list({ per_page: 10 }).catch(() => ({ data: [] })),
        ]).then(([reportRes, ordersRes]) => {
            setData(reportRes);
            setOrders(ordersRes?.data || []);
            setLoading(false);
        });
    }, []);

    const kpi = data?.kpi || {};
    const distribution = data?.distribution || {};
    const usage = data?.materials?.usage || [];

    const totalOrdersDist = (distribution.direct_orders || 0) + (distribution.catering_orders || 0);
    const directPct = totalOrdersDist ? Math.round((distribution.direct_orders / totalOrdersDist) * 100) : 50;
    const cateringPct = 100 - directPct;

    return (
        <>
            <Heading
                action={
                    <Button light onClick={() => window.print()}>
                        <Icons.Reports style={{ width: 16, height: 16 }} />
                        <span>Cetak Laporan</span>
                    </Button>
                }
                eyebrow="LAPORAN BULANAN REAL-TIME"
                subtitle="Evaluasi kepatuhan operasional, pemakaian bahan baku, dan distribusi pesanan."
                title="Laporan Operasional"
            />

            <Stats style={{ gridTemplateColumns: 'repeat(auto-fit, minmax(240px, 1fr))' }}>
                <Stat detail="Transaksi berhasil" icon={<Icons.Check style={{ width: 22, height: 22 }} />} label="Pesanan Selesai" value={kpi.completed_orders || 0} />
                <Stat detail={`${kpi.on_time_orders || 0} diserahkan tepat waktu`} icon={<Icons.Clock style={{ width: 22, height: 22 }} />} label="Pesanan Terlambat" tone="red" value={kpi.late_orders || 0} />
                <Stat detail="Dibatalkan" icon={<Icons.AlertTriangle style={{ width: 22, height: 22 }} />} label="Pesanan Dibatalkan" tone="red" value={kpi.cancelled_orders || 0} />
                <Stat detail="Sedang dimasak" icon={<Icons.Kitchen style={{ width: 22, height: 22 }} />} label="Dalam Proses" tone="blue" value={kpi.in_preparation_orders || 0} />
                <Stat detail="Estimasi omset berjalan" icon={<Icons.TrendingUp style={{ width: 22, height: 22 }} />} label="Total Pendapatan" value={rupiah(kpi.total_revenue || 0)} />
            </Stats>

            <div className="charts">
                <Panel>
                    <div className="panel-head">
                        <h2>Akumulasi Pemakaian Bahan Baku (Usage)</h2>
                        <small style={{ color: 'var(--text-muted)' }}>Buku Besar Transaksi</small>
                    </div>
                    {usage.map((u) => {
                        const pct = Math.min(100, Math.max(12, Math.round(u.total_quantity * 4)));
                        return (
                            <div className="usage-bar" key={u.ingredient_id}>
                                <div className="usage-bar-header">
                                    <b>{u.ingredient_name}</b>
                                    <span style={{ color: 'var(--primary-700)', fontWeight: 600 }}>
                                        {u.total_quantity} {u.base_unit}
                                    </span>
                                </div>
                                <div className="progress-track">
                                    <div className="progress-fill" style={{ width: `${pct}%` }} />
                                </div>
                            </div>
                        );
                    })}
                    {usage.length === 0 && !loading && (
                        <div style={{ textAlign: 'center', padding: '30px', color: 'var(--text-muted)', fontSize: 13 }}>
                            Belum ada riwayat pemakaian bahan baku yang tercatat di periode ini.
                        </div>
                    )}
                </Panel>

                <Panel>
                    <div className="panel-head">
                        <h2>Distribusi Tipe Layanan</h2>
                    </div>
                    <div style={{ textAlign: 'center', padding: '24px 0' }}>
                        <div style={{
                            width: 140,
                            height: 140,
                            borderRadius: '50%',
                            border: '10px solid var(--primary-100)',
                            borderTopColor: 'var(--primary-600)',
                            margin: '0 auto 16px',
                            display: 'grid',
                            placeItems: 'center',
                        }}>
                            <div>
                                <b style={{ fontSize: 24, display: 'block', color: 'var(--text-primary)' }}>{totalOrdersDist}</b>
                                <small style={{ color: 'var(--text-muted)' }}>Total Order</small>
                            </div>
                        </div>
                        <div style={{ display: 'flex', justifyContent: 'center', gap: 20, fontSize: 13 }}>
                            <span style={{ display: 'flex', alignItems: 'center', gap: 6 }}>
                                <span style={{ width: 10, height: 10, borderRadius: '50%', background: 'var(--primary-600)' }} />
                                Langsung: <b>{directPct}%</b>
                            </span>
                            <span style={{ display: 'flex', alignItems: 'center', gap: 6 }}>
                                <span style={{ width: 10, height: 10, borderRadius: '50%', background: 'var(--primary-200)' }} />
                                Katering: <b>{cateringPct}%</b>
                            </span>
                        </div>
                    </div>
                </Panel>
            </div>

            <Panel>
                <div className="panel-head">
                    <h2>Transaksi Terkini</h2>
                </div>
                <OrderTable orders={orders} onSelectOrder={onSelectOrder} />
            </Panel>
        </>
    );
}

const formatPhone = (phone) => (phone ? `0${String(phone).replace(/^62/, '')}`.replace(/(\d{4})(?=\d)/g, '$1 ') : '-');

function WhatsAppContact({ showToast }) {
    const [setting, setSetting] = useState(null);
    const [phone, setPhone] = useState('');
    const [loading, setLoading] = useState(true);
    const [saving, setSaving] = useState(false);
    const [error, setError] = useState('');

    const loadSetting = useCallback(async () => {
        setLoading(true);
        try {
            const res = await api.settings.whatsapp();
            setSetting(res.data);
            setPhone(formatPhone(res.data.phone));
        } catch (err) {
            setError(err.message);
        } finally {
            setLoading(false);
        }
    }, []);

    useEffect(() => { loadSetting(); }, [loadSetting]);

    const handleSubmit = async (event) => {
        event.preventDefault();
        if (!phone.trim()) { setError('Nomor WhatsApp wajib diisi.'); return; }
        setSaving(true);
        setError('');
        try {
            const res = await api.settings.updateWhatsapp({ phone: phone.trim() });
            setSetting(res.data);
            setPhone(formatPhone(res.data.phone));
            showToast(`Nomor WhatsApp warung diganti ke ${formatPhone(res.data.phone)}. Webhook memakai nomor ini mulai sekarang.`);
        } catch (err) {
            setError(err.message);
        } finally {
            setSaving(false);
        }
    };

    return (
        <>
            <Heading
                eyebrow="PENGATURAN WHATSAPP"
                title="Nomor WhatsApp Warung"
                subtitle="Nomor ini dipakai webhook untuk menerima pesanan otomatis dan untuk tombol chat warung."
            />
            <Panel className="whatsapp-contact">
                <Icons.WhatsApp width={36} height={36} aria-hidden="true" />
                {loading ? <p role="status">Memuat pengaturan...</p> : <>
                    <h2>{formatPhone(setting?.phone)}</h2>
                    {setting && (setting.gateway_phone
                        ? (setting.gateway_matches
                            ? <Badge tone="green">Gateway WhatsApp terhubung ke nomor ini</Badge>
                            : <p role="alert">Gateway WhatsApp sedang login dengan nomor {formatPhone(setting.gateway_phone)}, bukan nomor warung. Pesan masuk akan diabaikan sampai nomor warung dilogin di gateway (scan QR di GOWA).</p>)
                        : <p role="alert">Gateway WhatsApp tidak terhubung atau belum login. Pesanan WhatsApp tidak akan masuk.</p>)}
                    <form onSubmit={handleSubmit} style={{ display: 'grid', gap: 12, width: '100%', maxWidth: 420, textAlign: 'left' }}>
                        {error && <p role="alert">{error}</p>}
                        <div className="form-group"><label htmlFor="whatsapp-phone">Ganti Nomor WhatsApp</label><input id="whatsapp-phone" className="form-control" inputMode="tel" maxLength={20} value={phone} onChange={(event) => setPhone(event.target.value)} placeholder="Contoh: 0812 3456 7890" /></div>
                        <Button type="submit" disabled={saving}>{saving ? 'Menyimpan...' : 'Simpan Nomor'}</Button>
                    </form>
                    {setting?.phone && <a className="btn" href={`https://wa.me/${setting.phone}`} target="_blank" rel="noopener noreferrer">Buka WhatsApp Warung</a>}
                    <p>Format pesanan otomatis: <b>Pesan Nasi Ayam Bakar 2</b>. Nama menu harus sesuai daftar menu aktif dan stok bahan harus cukup.</p>
                </>}
            </Panel>
        </>
    );
}

// MAIN DASHBOARD APP CONTAINER
// Daftar pesanan antar: Siap, Dalam Pengantaran, lalu Telah Diterima
function Delivery({ onSelectOrder, showToast, user }) {
    const [tab, setTab] = useState('Perlu Diantar');
    const [orders, setOrders] = useState([]);
    const [loading, setLoading] = useState(true);
    const [error, setError] = useState('');
    const [savingId, setSavingId] = useState(null);
    const canDeliver = hasRole(user, ['OWNER_ADMIN', 'DELIVERY']);
    const isDone = tab === 'Telah Diterima';

    const loadDeliveries = useCallback(async () => {
        try {
            const res = await api.deliveries.list(isDone ? { status: 'DELIVERED' } : {});
            setOrders(res.data || []);
            setError('');
        } catch (err) {
            setOrders([]);
            setError(err.message);
        } finally {
            setLoading(false);
        }
    }, [isDone]);

    useEffect(() => {
        setLoading(true);
        setOrders([]);
        loadDeliveries();
        const interval = setInterval(loadDeliveries, 10000);
        return () => clearInterval(interval);
    }, [loadDeliveries, user?.id]);

    const handleStep = async (order) => {
        const starting = order.delivery.delivery_status === 'PENDING';
        setSavingId(order.id);
        try {
            await (starting ? api.deliveries.start : api.deliveries.complete)(order.id, order.lock_version);
            showToast(starting ? `Pesanan ${order.order_number} dalam pengantaran.` : `Pesanan ${order.order_number} telah diterima pelanggan.`);
        } catch (err) {
            showToast(err.message, 'error');
        } finally {
            await loadDeliveries();
            setSavingId(null);
        }
    };

    return (
        <>
            <Heading
                eyebrow="PENGANTARAN PESANAN"
                subtitle="Antar pesanan yang sudah siap, mulai dari target waktu paling awal."
                title="Pengantaran"
            />
            <Panel className="filters">
                <Tabs options={['Perlu Diantar', 'Telah Diterima']} setValue={setTab} value={tab} />
            </Panel>
            {error && <Panel><p role="alert" style={{ color: 'var(--danger)', margin: 0 }}>{error}</p></Panel>}
            {!error && !orders.length && (
                <Panel><p style={{ textAlign: 'center', padding: 30, margin: 0, color: 'var(--text-muted)' }}>
                    {loading ? 'Memuat pesanan antar...' : isDone ? 'Belum ada pesanan yang diterima pelanggan.' : 'Belum ada pesanan antar yang siap dikirim.'}
                </p></Panel>
            )}
            <div style={{ display: 'grid', gridTemplateColumns: 'repeat(auto-fill, minmax(min(100%, 320px), 1fr))', gap: 16 }}>
                {orders.map((order) => {
                    const badge = getOrderBadge(order);
                    const delivery = order.delivery;
                    return (
                        <Panel key={order.id} style={{ display: 'grid', gap: 12, alignContent: 'start', margin: 0 }}>
                            <div style={{ display: 'flex', justifyContent: 'space-between', gap: 10, alignItems: 'start' }}>
                                <div>
                                    <b style={{ fontSize: 16 }}>{order.customer_name || 'Pelanggan'}</b>
                                    <div style={{ fontSize: 12, color: 'var(--text-muted)' }}>{order.order_number}</div>
                                </div>
                                <div style={{ display: 'grid', justifyItems: 'end', gap: 6 }}>
                                    <Badge tone={badge.tone}>{badge.label}</Badge>
                                    <LateBadge order={order} />
                                </div>
                            </div>
                            <div style={{ fontSize: 14, display: 'grid', gap: 6 }}>
                                <span><b>Alamat:</b> {delivery.address}</span>
                                <span><b>Kontak:</b> <a href={`tel:${delivery.recipient_contact.replace(/[^\d+]/g, '')}`}>{delivery.recipient_contact}</a></span>
                                <span><b>Target:</b> {formatDate(order.target_at)}</span>
                                <span><b>Pesanan:</b> {(order.items || []).map((item) => `${item.quantity}x ${item.menu_name_snapshot}`).join(', ')}</span>
                                <span><b>Sisa tagihan:</b> {rupiah(order.billing?.remaining_amount)}</span>
                                {delivery.courier_name && <span><b>Petugas:</b> {delivery.courier_name}</span>}
                                {delivery.delivered_at && <span><b>Diterima:</b> {formatDate(delivery.delivered_at)}</span>}
                            </div>
                            <div style={{ display: 'flex', gap: 10, flexWrap: 'wrap' }}>
                                {!isDone && canDeliver && (
                                    <Button disabled={savingId !== null} onClick={() => handleStep(order)}>
                                        {delivery.delivery_status === 'PENDING' ? 'Mulai Antar' : '✓ Telah Diterima'}
                                    </Button>
                                )}
                                <Button light onClick={() => onSelectOrder(order.id)}>Detail</Button>
                            </div>
                        </Panel>
                    );
                })}
            </div>
        </>
    );
}

const localDate = (date = new Date()) => date.toLocaleDateString('en-CA', { timeZone: 'Asia/Jakarta' });

function ExpenseModal({ expense = null, onClose, onSuccess, showToast }) {
    const [form, setForm] = useState({
        expense_date: expense?.expense_date || localDate(),
        category: expense?.category || 'INGREDIENT',
        amount: expense ? String(expense.amount) : '',
        description: expense?.description || '',
    });
    const [reason, setReason] = useState('');
    const [error, setError] = useState('');
    const [saving, setSaving] = useState(false);
    // Kunci tetap selama formulir terbuka, sehingga percobaan ulang tidak mencatat pengeluaran dua kali.
    const [idempotencyKey] = useState(createIdempotencyKey);
    const setField = (name) => (event) => setForm((current) => ({ ...current, [name]: event.target.value }));

    const handleSubmit = async (event) => {
        event.preventDefault();
        if (!form.expense_date || !(Number(form.amount) > 0) || !form.description.trim() || (expense && !reason.trim())) {
            setError(`Isi tanggal, nominal lebih dari nol, keterangan${expense ? ', dan alasan koreksi' : ''}.`);
            return;
        }
        const payload = { ...form, amount: Number(form.amount), description: form.description.trim() };
        setSaving(true);
        setError('');
        try {
            if (expense) {
                await api.expenses.update(expense.id, { ...payload, reason: reason.trim(), lock_version: expense.lock_version });
            } else {
                await api.expenses.create(payload, idempotencyKey);
            }
            showToast(expense ? 'Koreksi pengeluaran tersimpan.' : 'Pengeluaran berhasil dicatat.');
            onSuccess();
        } catch (err) {
            setError(err.message);
            setSaving(false);
        }
    };

    return (
        <Modal onClose={onClose} title={expense ? 'Koreksi Pengeluaran' : 'Catat Pengeluaran'}>
            <form onSubmit={handleSubmit} style={{ display: 'grid', gap: 16 }}>
                <div className="form-group">
                    <label htmlFor="expense-date">Tanggal</label>
                    <input className="form-control" id="expense-date" max={localDate()} onChange={setField('expense_date')} type="date" value={form.expense_date} />
                </div>
                <div className="form-group">
                    <label htmlFor="expense-category">Kategori</label>
                    <select className="form-control" id="expense-category" onChange={setField('category')} value={form.category}>
                        {Object.entries(EXPENSE_CATEGORIES).map(([code, label]) => <option key={code} value={code}>{label}</option>)}
                    </select>
                </div>
                <div className="form-group">
                    <label htmlFor="expense-amount">Nominal (Rp)</label>
                    <input className="form-control" id="expense-amount" inputMode="numeric" min="1" onChange={setField('amount')} step="any" type="number" value={form.amount} />
                </div>
                <div className="form-group">
                    <label htmlFor="expense-description">Keterangan</label>
                    <input className="form-control" id="expense-description" maxLength={255} onChange={setField('description')} placeholder="Contoh: Belanja telur 2 kg" value={form.description} />
                </div>
                {expense && (
                    <div className="form-group">
                        <label htmlFor="expense-reason">Alasan koreksi</label>
                        <input className="form-control" id="expense-reason" maxLength={255} onChange={(event) => setReason(event.target.value)} placeholder="Contoh: Salah ketik nominal" value={reason} />
                    </div>
                )}
                {error && <p role="alert" style={{ color: 'var(--danger)', margin: 0 }}>{error}</p>}
                <div style={{ display: 'flex', justifyContent: 'flex-end', gap: 10 }}>
                    <Button light disabled={saving} onClick={onClose}>Batal</Button>
                    <Button disabled={saving} type="submit">{saving ? 'Menyimpan...' : expense ? 'Simpan Koreksi' : 'Simpan Pengeluaran'}</Button>
                </div>
            </form>
        </Modal>
    );
}

// Pengeluaran operasional dan ringkasan arus kas
function Finance({ showToast, user }) {
    const [from, setFrom] = useState(() => localDate());
    const [to, setTo] = useState(() => localDate());
    const [cashFlow, setCashFlow] = useState(null);
    const [expenses, setExpenses] = useState([]);
    const [error, setError] = useState('');
    const [editing, setEditing] = useState(null);

    const loadFinance = useCallback(async () => {
        if (!from || !to) return;
        try {
            const [cashFlowRes, expensesRes] = await Promise.all([
                api.reports.cashFlow({ from, to }),
                api.expenses.list({ from, to, per_page: 100 }),
            ]);
            setCashFlow(cashFlowRes);
            setExpenses(expensesRes.data || []);
            setError('');
        } catch (err) {
            setCashFlow(null);
            setExpenses([]);
            setError(err.message);
        }
    }, [from, to]);

    useEffect(() => {
        loadFinance();
    }, [loadFinance, user?.id]);

    const breakdown = (values, labels) => Object.entries(values || {}).map(([code, total]) => `${labels[code]} ${rupiah(total)}`).join(' · ') || 'Belum ada catatan';

    return (
        <>
            <Heading
                action={<Button onClick={() => setEditing({})}><Icons.Plus style={{ width: 17, height: 17 }} /><span>Catat Pengeluaran</span></Button>}
                eyebrow="KEUANGAN OPERASIONAL"
                subtitle="Ringkasan uang masuk dan keluar. Ini bukan laporan laba rugi."
                title="Arus Kas"
            />

            <Panel className="filters">
                <div className="form-group">
                    <label htmlFor="cash-from">Dari tanggal</label>
                    <input className="form-control" id="cash-from" max={to} onChange={(event) => setFrom(event.target.value)} type="date" value={from} />
                </div>
                <div className="form-group">
                    <label htmlFor="cash-to">Sampai tanggal</label>
                    <input className="form-control" id="cash-to" min={from} onChange={(event) => setTo(event.target.value)} type="date" value={to} />
                </div>
            </Panel>

            {error && <Panel><p role="alert" style={{ color: 'var(--danger)', margin: 0 }}>{error}</p></Panel>}

            <Stats>
                <Stat detail={breakdown(cashFlow?.income.by_method, PAYMENT_METHODS)} icon={<Icons.TrendingUp style={{ width: 22, height: 22 }} />} label="Penerimaan" value={rupiah(cashFlow?.income.total)} />
                <Stat detail={breakdown(cashFlow?.expense.by_category, EXPENSE_CATEGORIES)} icon={<Icons.Finance style={{ width: 22, height: 22 }} />} label="Pengeluaran" tone="red" value={rupiah(cashFlow?.expense.total)} />
                <Stat detail="Penerimaan dikurangi pengeluaran" icon={<Icons.Reports style={{ width: 22, height: 22 }} />} label="Selisih Kas" tone="blue" value={rupiah(cashFlow?.net)} />
            </Stats>

            <Panel>
                <div className="panel-head"><h2>Daftar Pengeluaran</h2></div>
                {!expenses.length ? (
                    <p style={{ textAlign: 'center', padding: 30, margin: 0, color: 'var(--text-muted)' }}>Belum ada pengeluaran pada periode ini.</p>
                ) : (
                    <div className="table-wrap">
                        <table>
                            <thead><tr><th>Tanggal</th><th>Kategori</th><th>Keterangan</th><th>Nominal</th><th>Pencatat</th><th>Aksi</th></tr></thead>
                            <tbody>
                                {expenses.map((expense) => (
                                    <tr key={expense.id}>
                                        <td>{formatDay(expense.expense_date)}</td>
                                        <td>{EXPENSE_CATEGORIES[expense.category]}</td>
                                        <td>
                                            <b>{expense.description}</b>
                                            {expense.corrections.map((correction) => (
                                                <div key={correction.corrected_at} style={{ fontSize: 12, color: 'var(--text-muted)' }}>
                                                    Dikoreksi {formatDate(correction.corrected_at)} oleh {correction.corrected_by_name}: {describeCorrection(correction)}. Alasan: {correction.after.reason}
                                                </div>
                                            ))}
                                        </td>
                                        <td style={{ whiteSpace: 'nowrap' }}><b>{rupiah(expense.amount)}</b></td>
                                        <td>{expense.recorded_by_name}</td>
                                        <td><button className="detail" onClick={() => setEditing(expense)} type="button">Koreksi</button></td>
                                    </tr>
                                ))}
                            </tbody>
                        </table>
                    </div>
                )}
            </Panel>

            {editing && (
                <ExpenseModal
                    expense={editing.id ? editing : null}
                    onClose={() => setEditing(null)}
                    onSuccess={() => { setEditing(null); loadFinance(); }}
                    showToast={showToast}
                />
            )}
        </>
    );
}

const formatDay = (day) => new Date(`${day}T00:00:00`).toLocaleDateString('id-ID', { day: 'numeric', month: 'short', year: 'numeric' });

function describeCorrection({ before, after }) {
    const fields = {
        expense_date: ['tanggal', formatDay],
        category: ['kategori', (value) => EXPENSE_CATEGORIES[value]],
        amount: ['nominal', rupiah],
        description: ['keterangan', (value) => `"${value}"`],
    };
    return Object.entries(fields)
        .filter(([field]) => before[field] !== after[field])
        .map(([field, [label, format]]) => `${label} ${format(before[field])} menjadi ${format(after[field])}`)
        .join(', ');
}

const pages = {
    summary: Summary,
    orders: Orders,
    kitchen: Kitchen,
    whatsapp: WhatsAppContact,
    'new-order': NewOrder,
    catering: Catering,
    delivery: Delivery,
    finance: Finance,
    inventory: Inventory,
    recipes: Recipes,
    reports: Reports,
};


export default function DashboardApp() {
    const current = () => window.location.hash.slice(1) || 'summary';
    const [page, setPage] = useState(current);
    const [selectedOrderId, setSelectedOrderId] = useState(null);
    const [toasts, setToasts] = useState([]);
    const [user, setUser] = useState(() => (typeof window !== 'undefined' ? window.__INITIAL_USER__ : null));

    const showToast = useCallback((message, type = 'success') => {
        const id = Date.now() + Math.random();
        setToasts((prev) => [...prev, { id, message, type }]);
        setTimeout(() => {
            setToasts((prev) => prev.filter((t) => t.id !== id));
        }, 4000);
    }, []);

    useEffect(() => {
        if (!user) {
            api.auth.me().then((res) => {
                setUser(res.data);
            }).catch(() => {
                api.auth.login('admin@silihasih.com', 'password').then((res) => {
                    setUser(res.data);
                }).catch(() => {});
            });
        }
    }, [user]);

    useEffect(() => {
        const fn = () => setPage(current());
        window.addEventListener('hashchange', fn);
        return () => window.removeEventListener('hashchange', fn);
    }, []);

    const handleSwitchUser = async (email) => {
        try {
            const res = await api.auth.login(email, 'password');
            setUser(res.data);
            showToast(`Beralih ke akun ${res.data.name} (${roleLabel(res.data)})!`);
        } catch (err) {
            showToast(err.message, 'error');
        }
    };

    const handleLogout = async () => {
        try {
            await api.auth.logout();
            setUser(null);
            showToast('Anda telah logout dari sesi.');
        } catch (err) {
            showToast(err.message, 'error');
        }
    };

    const PageComponent = useMemo(() => pages[page] || Summary, [page]);

    return (
        <Layout
            onLogout={handleLogout}
            onSwitchUser={handleSwitchUser}
            page={page}
            user={user}
        >
            <PageComponent
                onSelectOrder={(id) => setSelectedOrderId(id)}
                showToast={showToast}
                user={user}
            />

            {selectedOrderId && (
                <OrderDetailModal
                    onClose={() => setSelectedOrderId(null)}
                    onRefresh={() => {}}
                    orderId={selectedOrderId}
                    showToast={showToast}
                    user={user}
                />
            )}

            <ToastContainer toasts={toasts} />
        </Layout>
    );
}
