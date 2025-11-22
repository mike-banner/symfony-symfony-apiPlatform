import React, { useEffect, useState } from 'react';
import { User } from 'lucide-react';

export default function Authors() {
    const [authors, setAuthors] = useState([]);
    const [loading, setLoading] = useState(true);

    useEffect(() => {
        fetch('http://localhost:8085/api/authors', {
            headers: { 'Accept': 'application/ld+json' }
        })
            .then(res => res.json())
            .then(data => {
                setAuthors(data['hydra:member']);
                setLoading(false);
            })
            .catch(err => {
                console.error(err);
                setLoading(false);
            });
    }, []);

    if (loading) return <div className="container" style={{ padding: '2rem' }}>Loading authors...</div>;

    return (
        <main style={{ padding: '2rem 0' }}>
            <div className="container">
                <h1 style={{ marginBottom: '2rem' }}>Featured Authors</h1>

                <div style={{ display: 'grid', gridTemplateColumns: 'repeat(auto-fill, minmax(300px, 1fr))', gap: '1.5rem' }}>
                    {authors.map(author => (
                        <div key={author['@id']} className="card">
                            <div style={{ display: 'flex', alignItems: 'center', gap: '1rem', marginBottom: '1rem' }}>
                                <div style={{ padding: '1rem', borderRadius: '50%', backgroundColor: 'var(--bg-primary)', border: '1px solid var(--border)' }}>
                                    <User size={24} color="var(--accent)" />
                                </div>
                                <div>
                                    <h3 style={{ margin: 0 }}>{author.name}</h3>
                                    <div style={{ color: 'var(--text-secondary)', fontSize: '0.9rem' }}>
                                        {author.nationality || 'Unknown Nationality'}
                                    </div>
                                </div>
                            </div>
                            <p style={{ color: 'var(--text-secondary)', fontSize: '0.95rem', lineHeight: '1.5', margin: 0 }}>
                                {author.biography ? (author.biography.length > 100 ? author.biography.substring(0, 100) + '...' : author.biography) : 'No biography available.'}
                            </p>
                        </div>
                    ))}
                </div>
            </div>
        </main>
    );
}
