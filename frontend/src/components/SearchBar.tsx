function SearchBar() {
  return (
    <form action="/store" className="search-bar" role="search">
      <span className="search-symbol" aria-hidden="true">⌕</span>
      <input
        aria-label="Search games, gift cards, and memberships"
        name="q"
        placeholder="Search games, gift cards, and more"
        type="search"
        required
      />
      <button aria-label="Search" type="submit">Search</button>
    </form>
  )
}

export default SearchBar
