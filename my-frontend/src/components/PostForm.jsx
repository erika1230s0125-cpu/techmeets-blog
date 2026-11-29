import { useState } from 'react'
import axios from 'axios'

function PostForm({onCreated}) {
  // ① 入力中の値を入れる state（タイトル用、カテゴリー用、本文用の3つ）
  const [title, setTitle] = useState('')
  const [category, setCategory] = useState('')
  const [content, setContent] = useState('')

  // ② 送信ボタンを押したときに動く関数
  const handleSubmit = (e) => {
    e.preventDefault()   // ページの再読み込みを止める

    axios.post('http://localhost/api/posts', { title, category, content })
      .then(() => {
        // ③ 送信が成功したら、入力欄を空に戻す
        setTitle('')
        setCategory('')
        setContent('')
        onCreated()
      })
      .catch(err => console.error('登録失敗:', err.response?.data))
  }

  // ④ 画面に出すフォーム
  return (
    <form onSubmit={handleSubmit}>
      
      <input
        value={title}
        onChange={e => setTitle(e.target.value)}
        placeholder="タイトル"
      />
      <input
        value={category}
        onChange={e => setCategory(e.target.value)}
        placeholder="カテゴリー"
      />
      <textarea
        value={content}
        onChange={e => setContent(e.target.value)}
        placeholder="本文"
      />
      <button type="submit">投稿する</button>
    </form>
  )
}

export default PostForm
