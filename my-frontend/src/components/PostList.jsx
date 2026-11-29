function PostList({posts}) {

  return (
    <ul>
      {posts.map(post => (
        <li key={post.id}><p>{post.title}</p>{post.content}（{post.user.name}）</li>
      ))}
    </ul>
  )
}
export default PostList
