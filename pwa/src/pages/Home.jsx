import React, { useEffect, useState } from 'react';
import { Link } from 'react-router-dom';
import { ArrowRight, Book, Users, Star, Package } from 'lucide-react';

export default function Home() {
    const [stats, setStats] = useState({ books: 0, authors: 0, reviews: 0 });
    const [loading, setLoading] = useState(true);

    useEffect(() => {
        // Fetch API entrypoint to get available resources
        fetch('http://localhost:8085/api', {
            headers: { 'Accept': 'application/ld+json' }
        })
            .then(res => res.json())
            .then(data => {
                // In a real app we would fetch counts from specific endpoints
                // For now we just verify connection
                setLoading(false);
            })
            .catch(err => {
                console.error('API Error:', err);
                setLoading(false);
            });
    }, []);

    const StatCard = ({ icon: Icon, label, value, color }) => (
        <div className="card">
            <div style={{ display: 'flex', alignItems: 'center', gap: '1rem', marginBottom: '0.5rem' }}>
                <div style={{ padding: '0.5rem', borderRadius: '0.5rem', backgroundColor: `${color}20`, color: color }}>
                    <Icon size={24} />
                </div>
                <span style={{ color: 'var(--text-secondary)' }}>{label}</span>
            </div>
            <div style={{ fontSize: '2rem', fontWeight: 'bold' }}>{value}</div>
        </div>
    );

    return (
        <main style={{ padding: '2rem 0' }}>
            <div className="container">
                {/* Hero Section */}
                <div style={{
                    textAlign: 'center',
                    padding: '4rem 0',
                    background: 'linear-gradient(to bottom right, var(--bg-secondary), transparent)',
                    borderRadius: '1rem',
                    marginBottom: '3rem'
                }}>
                    <h1 style={{ fontSize: '3.5rem', marginBottom: '1rem', background: 'linear-gradient(to right, #fff, #94a3b8)', WebkitBackgroundClip: 'text', WebkitTextFillColor: 'transparent' }}>
                        Welcome to LibraryOS
                    </h1>
                    <p style={{ fontSize: '1.25rem', color: 'var(--text-secondary)', maxWidth: '600px', margin: '0 auto 2rem' }}>
                        Your modern gateway to a universe of books. Manage inventory, track orders, and discover new authors.
                    </p>
                    <div style={{ display: 'flex', gap: '1rem', justifyContent: 'center' }}>
                        <Link to="/books" className="btn btn-primary" style={{ padding: '0.75rem 1.5rem', fontSize: '1.1rem', textDecoration: 'none', display: 'inline-block' }}>
                            Browse Collection
                        </Link>
                        <a href="http://localhost:8085/api" className="btn" style={{ padding: '0.75rem 1.5rem', fontSize: '1.1rem', border: '1px solid var(--border)', color: 'var(--text-primary)', textDecoration: 'none', display: 'inline-block' }}>
                            Documentation
                        </a>
                    </div>
                </div>

                {/* Stats Grid */}
                <div style={{ display: 'grid', gridTemplateColumns: 'repeat(auto-fit, minmax(250px, 1fr))', gap: '1.5rem', marginBottom: '4rem' }}>
                    <StatCard icon={Book} label="Total Books" value="1,248" color="#8b5cf6" />
                    <StatCard icon={Users} label="Active Authors" value="86" color="#3b82f6" />
                    <StatCard icon={Star} label="User Reviews" value="3,420" color="#eab308" />
                    <StatCard icon={Package} label="Pending Orders" value="12" color="#ec4899" />
                </div>

                {/* Featured Section */}
                <h2 style={{ fontSize: '2rem', marginBottom: '1.5rem' }}>Featured Categories</h2>
                <div style={{ display: 'grid', gridTemplateColumns: 'repeat(auto-fit, minmax(300px, 1fr))', gap: '1.5rem' }}>
                    {['Science Fiction', 'Fantasy', 'Thriller'].map(cat => (
                        <Link key={cat} to="/categories" className="card" style={{ cursor: 'pointer', textDecoration: 'none', display: 'block' }}>
                            <div style={{ display: 'flex', justifyContent: 'space-between', alignItems: 'center', marginBottom: '1rem' }}>
                                <h3 style={{ margin: 0, color: 'var(--text-primary)' }}>{cat}</h3>
                                <ArrowRight size={20} color="var(--accent)" />
                            </div>
                            <p style={{ color: 'var(--text-secondary)', margin: 0 }}>
                                Explore our curated collection of {cat.toLowerCase()} masterpieces.
                            </p>
                        </Link>
                    ))}
                </div>
            </div>
        </main>
    );
}
