import React from 'react';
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
                <div style={{ display: 'flex', alignItems: 'center', gap: '0.75rem', color: 'var(--accent)', fontWeight: 'bold', fontSize: '1.25rem' }}>
                    <BookOpen />
                    <span>LibraryOS</span>
                </div>

                <nav style={{ display: 'flex', gap: '2rem' }}>
                    {['Books', 'Authors', 'Categories', 'Publishers'].map(item => (
                        <a key={item} href="#" style={{ color: 'var(--text-secondary)', textDecoration: 'none', fontSize: '0.95rem', transition: 'color 0.2s' }}
                            onMouseOver={e => e.target.style.color = 'var(--text-primary)'}
                            onMouseOut={e => e.target.style.color = 'var(--text-secondary)'}>
                            {item}
                        </a>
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
