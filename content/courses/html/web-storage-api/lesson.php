<h2>Understand the topic</h2>
<p>Web Storage keeps string values for an origin. localStorage can persist across sessions; sessionStorage is scoped to a top-level browsing session. Serialize objects with JSON and handle errors because access can be blocked or storage can be full. Storage is not a database backup or secure vault. Users can clear it, and scripts running in the same origin can read it.</p>
<h2>Worked example</h2>
<pre><code>try {
  localStorage.setItem(&quot;html-study-plan&quot;, JSON.stringify({ next: &quot;forms&quot; }));
  const saved = JSON.parse(localStorage.getItem(&quot;html-study-plan&quot;) || &quot;null&quot;);
  console.log(saved?.next);
} catch (error) {
  console.log(&quot;Study preference could not be saved.&quot;);
}</code></pre>
<p>Try this on your own local course page in developer tools. The isolated live-example iframe has an opaque origin and may reject storage access, so this example is shown as source.</p>
<h2>Practice</h2>
<p>Remove only the html-study-plan key without erasing other application preferences.</p>
<details><summary>Show a suggested answer</summary><pre><code>localStorage.removeItem(&quot;html-study-plan&quot;);</code></pre></details>
<h2>Common mistake</h2>
<p>Do not store passwords or assume localStorage.clear only affects your current feature. It clears all storage keys for that origin.</p>
<p><a href="https://developer.mozilla.org/en-US/docs/Web/HTML" target="_blank" rel="noopener noreferrer">HTML documentation</a></p>
