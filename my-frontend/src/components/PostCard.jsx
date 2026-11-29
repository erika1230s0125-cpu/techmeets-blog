function PostCard({ post }) {
  return (
    <li>
      <p>{post.title}</p>
      <p>{post.category}</p>
      <p>{post.content}</p>
      <p>投稿者：{post.user.name}</p>
    </li>
  )
}

export default PostCard
