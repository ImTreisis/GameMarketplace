function SearchBar() {
  return (
    <div className="search-bar" role="search">
      <span className="search-symbol" aria-hidden="true">⌕</span>
      <input
        aria-label="Search games, gift cards, and memberships"
        disabled
        placeholder="Search games, gift cards, and more"
        type="search"
      />
      <button aria-label="Search" disabled type="button">Search</button>
    </div>
  )
}

export default SearchBar
