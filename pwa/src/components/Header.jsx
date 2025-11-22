import React from 'react';
import { Link } from 'react-router-dom';
import { BookOpen, ShoppingCart, User, Search } from 'lucide-react';

export default function Header() {
    return (
        <header style={{
            borderBottom: '1px solid var(--border)',
            backgroundColor: 'rgba(15, 23, 42, 0.8)',
            backdropFilter: 'blur(8px)',
            position: 'sticky',
            top: 0,
            zIndex: 50
        }}>
            <div className="container" style={{ height: '4rem', display: 'flex', alignItems: 'center', justifyContent: 'space-between' }}>
                <Link to="/" style={{ display: 'flex', alignItems: 'center', gap: '0.75rem', color: 'var(--accent)', fontWeight: 'bold', fontSize: '1.25rem', textDecoration: 'none' }}>
                    <BookOpen />
                    <span>LibraryOS</span>
                </Link>

                <nav style={{ display: 'flex', gap: '2rem' }}>
                    {[
                        { label: 'Books', url: '/books' },
                        { label: 'Authors', url: '/authors' },
                        { label: 'Categories', url: '/categories' },
                        { label: 'Publishers', url: '/publishers' }
                    ].map(item => (
                        <Link key={item.label} to={item.url} style={{ color: 'var(--text-secondary)', textDecoration: 'none', fontSize: '0.95rem', transition: 'color 0.2s' }}
                            onMouseOver={e => e.target.style.color = 'var(--text-primary)'}
                            onMouseOut={e => e.target.style.color = 'var(--text-secondary)'}>
                            {item.label}
                        </Link>
                    ))}
                </nav>

                <div style={{ display: 'flex', alignItems: 'center', gap: '1rem' }}>
                    <button className="btn" style={{ color: 'var(--text-secondary)', background: 'transparent' }}>
                        <Search size={20} />
                    </button>
                    <button className="btn" style={{ color: 'var(--text-secondary)', background: 'transparent' }}>
                        <ShoppingCart size={20} />
                    </button>
                    <button className="btn btn-primary" style={{ display: 'flex', alignItems: 'center', gap: '0.5rem' }}>
                        <User size={18} />
                        <span>Login</span>
                    </button>
                </div>
            </div>
        </header>
    );
}
