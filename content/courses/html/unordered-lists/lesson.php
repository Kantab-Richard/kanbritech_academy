<h2>Understand the topic</h2>
<p>An unordered list groups items without ranking or sequence. Its default bullet appearance can change with list-style-type, but its meaning remains a list. A nested list belongs inside the li that it expands. This is useful for navigation groups, materials, and related features where rearranging items would not change the instructions.</p>
<h2>Worked example</h2>
<pre><code>&lt;ul&gt;&lt;li&gt;Frontend&lt;ul&gt;&lt;li&gt;HTML&lt;/li&gt;&lt;li&gt;CSS&lt;/li&gt;&lt;/ul&gt;&lt;/li&gt;&lt;li&gt;Backend&lt;/li&gt;&lt;/ul&gt;</code></pre>
<p>The nested HTML and CSS items are part of Frontend because their ul is inside that li.</p>
<h2>Practice</h2>
<p>Create a shopping list with a Fruit item containing Mango and Orange.</p>
<details><summary>Show a suggested answer</summary><pre><code>&lt;ul&gt;&lt;li&gt;Fruit&lt;ul&gt;&lt;li&gt;Mango&lt;/li&gt;&lt;li&gt;Orange&lt;/li&gt;&lt;/ul&gt;&lt;/li&gt;&lt;/ul&gt;</code></pre></details>
<h2>Common mistake</h2>
<p>Do not put a nested ul beside its parent li. Place it inside the item it belongs to.</p>
<p><a href="https://developer.mozilla.org/en-US/docs/Web/HTML" target="_blank" rel="noopener noreferrer">HTML documentation</a></p>
