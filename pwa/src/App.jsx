import React from 'react';
import { BrowserRouter as Router, Routes, Route } from 'react-router-dom';
import Header from './components/Header';
import Home from './pages/Home';
import Books from './pages/Books';
import Authors from './pages/Authors';
import Categories from './pages/Categories';
import Publishers from './pages/Publishers';

function App() {
    return (
        <Router>
            <div className="app">
                <Header />
                <Routes>
                    <Route path="/" element={<Home />} />
                    <Route path="/books" element={<Books />} />
                    <Route path="/authors" element={<Authors />} />
                    <Route path="/categories" element={<Categories />} />
                    <Route path="/publishers" element={<Publishers />} />
                </Routes>
            </div>
        </Router>
    );
}

export default App;
