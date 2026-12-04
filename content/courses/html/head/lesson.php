<h2>Understand the topic</h2>
<p>The head contains metadata and resource declarations rather than the main visible content. Common entries include character encoding, the document title, viewport settings, a description, stylesheets, icons, and deferred scripts. Put the charset declaration early. Metadata should describe this particular document rather than being copied unchanged across unrelated pages.</p>
<h2>Worked example</h2>
<pre><code>&lt;head&gt;
  &lt;meta charset=&quot;utf-8&quot;&gt;
  &lt;meta name=&quot;viewport&quot; content=&quot;width=device-width, initial-scale=1&quot;&gt;
  &lt;meta name=&quot;description&quot; content=&quot;Find beginner workshops at our community library.&quot;&gt;
  &lt;title&gt;Workshops | Community Library&lt;/title&gt;
  &lt;link rel=&quot;stylesheet&quot; href=&quot;styles.css&quot;&gt;
  &lt;script src=&quot;app.js&quot; defer&gt;&lt;/script&gt;
&lt;/head&gt;</code></pre>
<p>The viewport setting lets mobile layout use the device width. The title and description identify the document; the linked files provide presentation and behavior.</p>
<h2>Practice</h2>
<p>Write head metadata for a page called Library Membership.</p>
<details><summary>Show a suggested answer</summary><pre><code>&lt;meta charset=&quot;utf-8&quot;&gt;
&lt;meta name=&quot;viewport&quot; content=&quot;width=device-width, initial-scale=1&quot;&gt;
&lt;title&gt;Library Membership | Community Library&lt;/title&gt;</code></pre></details>
<h2>Common mistake</h2>
<p>Do not disable zoom through viewport settings. People need to enlarge text and controls.</p>
<p><a href="https://developer.mozilla.org/en-US/docs/Web/HTML" target="_blank" rel="noopener noreferrer">HTML documentation</a></p>
