import { useState, useEffect } from 'react'
import axios from 'axios'
import './App.css'
import PostList from './components/PostList'
import PostForm from './components/PostForm'

function App() {
  const [posts, setPosts] = useState([])
  const [loading, setLoading] = useState(true)

  // 一覧を取ってくる関数（何度でも呼べる）
  const fetchPosts = () => {
    axios.get('http://localhost:80/api/posts')
      .then(res => setPosts(res.data.data))
      .catch(err => console.error('取得失敗:', err))
      .finally(() => setLoading(false))
  }

  // 最初の表示のときに1回呼ぶ
  useEffect(() => {
    fetchPosts()
  }, [])

    return (
    <div>
      <h1>投稿一覧</h1>
      <PostForm onCreated={fetchPosts} />
      {loading ? <p>読み込み中...</p> : <PostList posts={posts} />}
    </div>
  )
}

export default App
