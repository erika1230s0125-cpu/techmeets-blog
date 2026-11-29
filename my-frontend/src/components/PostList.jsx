import { useState, useEffect } from 'react'
import axios from 'axios'

function PostList() {
  const [posts, setPosts] = useState([])
  const [loading, setLoading] = useState(true)

  useEffect(() => {
    axios.get('http://localhost:80/api/posts')
      .then(res => setPosts(res.data.data))
      .catch(err => console.error('取得失敗:', err))
      .finally(() => setLoading(false))
  }, [])  // [] = 初回マウント時のみ実行

  if (loading) return <p>読み込み中...</p>
  return (
    <ul>
      {posts.map(post => (
        <li key={post.id}><p>{post.title}</p>{post.content}（{post.user.name}）</li>
      ))}
    </ul>
  )
}
export default PostList
