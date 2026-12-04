<h2>Understand the topic</h2>
<p>URLs can be absolute, root-relative, or relative to the current document. An absolute URL includes a scheme and host. A leading slash starts at the current site root. A plain filename starts from the current directory, and ../ moves to a parent directory. URLs are not Windows filesystem paths; use forward slashes and deploy the referenced files.</p>
<h2>Worked example</h2>
<pre><code>&lt;!-- From /courses/html/index.html --&gt;
&lt;a href=&quot;lesson.html&quot;&gt;Same directory&lt;/a&gt;
&lt;a href=&quot;../index.html&quot;&gt;Parent directory&lt;/a&gt;
&lt;img src=&quot;/assets/icons/kanbritech_favicon.png&quot; alt=&quot;Academy emblem&quot; width=&quot;64&quot; height=&quot;64&quot;&gt;</code></pre>
<p>The image path starts at the server root. A site deployed under a subdirectory may need a base-path-aware URL rather than assuming the root layout.</p>
<h2>Practice</h2>
<p>From pages/about.html, reference an image in assets/photo.jpg at the project root.</p>
<details><summary>Show a suggested answer</summary><pre><code>&lt;img src=&quot;../assets/photo.jpg&quot; alt=&quot;Describe the photograph&quot;&gt;</code></pre></details>
<h2>Common mistake</h2>
<p>Do not use C:\Users\... in a public URL. A visitor cannot access your private filesystem path.</p>
<p><a href="https://developer.mozilla.org/en-US/docs/Web/HTML" target="_blank" rel="noopener noreferrer">HTML documentation</a></p>
