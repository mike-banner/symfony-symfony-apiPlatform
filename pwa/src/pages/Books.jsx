import React, { useEffect, useState } from 'react';
import { Star, Book as BookIcon } from 'lucide-react';

export default function Books() {
    const [books, setBooks] = useState([]);
    const [loading, setLoading] = useState(true);

    useEffect(() => {
        fetch('http://localhost:8085/api/books', {
            headers: { 'Accept': 'application/ld+json' }
        })
            .then(res => res.json())
            .then(data => {
                setBooks(data['hydra:member']);
                setLoading(false);
            })
            .catch(err => {
                console.error(err);
                setLoading(false);
            });
    }, []);

    if (loading) return <div className="container" style={{ padding: '2rem' }}>Loading books...</div>;

    return (
        <main style={{ padding: '2rem 0' }}>
            <div className="container">
                <h1 style={{ marginBottom: '2rem' }}>Library Collection</h1>

                <div style={{ display: 'grid', gridTemplateColumns: 'repeat(auto-fill, minmax(200px, 1fr))', gap: '2rem' }}>
                    {books.map(book => (
                        <div key={book['@id']} className="card" style={{ padding: '1rem', display: 'flex', flexDirection: 'column', height: '100%' }}>
                            <div style={{
                                aspectRatio: '2/3',
                                backgroundColor: '#334155',
                                borderRadius: '0.5rem',
                                marginBottom: '1rem',
                                display: 'flex',
                                alignItems: 'center',
                                justifyContent: 'center',
                                color: '#64748b'
                            }}>
                                <BookIcon size={48} />
                            </div>

                            <h3 style={{ margin: '0 0 0.5rem 0', fontSize: '1.1rem' }}>{book.title}</h3>

                            <div style={{ color: 'var(--text-secondary)', fontSize: '0.9rem', marginBottom: 'auto' }}>
                                {book.authors && book.authors.map(a => a.name).join(', ')}
                            </div>

                            <div style={{ display: 'flex', alignItems: 'center', gap: '0.5rem', marginTop: '1rem', color: '#eab308' }}>
                                <Star size={16} fill="#eab308" />
                                <span style={{ fontWeight: 'bold', color: 'var(--text-primary)' }}>{book.rating || 'N/A'}</span>
                            </div>
                        </div>
                    ))}
                </div>
            </div>
        </main>
    );
}
