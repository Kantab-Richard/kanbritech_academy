<h2>Understand the topic</h2>
<p>A YouTube embed uses an iframe with an embed URL rather than the ordinary watch-page URL. It loads third-party content and may involve privacy, network, and site-policy considerations. Use a descriptive title, a responsive aspect ratio, and a direct link alternative. Choose a real video that you have permission to use and that has useful captions.</p>
<h2>Worked example</h2>
<pre><code>&lt;!-- Replace VIDEO_ID with the chosen video identifier. --&gt;
&lt;iframe src=&quot;https://www.youtube-nocookie.com/embed/VIDEO_ID&quot; title=&quot;Captioned introduction to our workshop&quot; loading=&quot;lazy&quot; allow=&quot;fullscreen; picture-in-picture&quot; allowfullscreen style=&quot;width: 100%; aspect-ratio: 16 / 9; border: 0;&quot;&gt;&lt;/iframe&gt;</code></pre>
<p>The privacy-enhanced host is used, but it is still third-party content. The placeholder must be replaced before this becomes a playable embed.</p>
<h2>Practice</h2>
<p>Explain why a watch?v= URL should not be used as the iframe embed URL.</p>
<details><summary>Show a suggested answer</summary><pre><code>The watch URL is the full viewing page. Embedding uses /embed/ followed by the video identifier, subject to the video owner allowing embeds.</code></pre></details>
<h2>Common mistake</h2>
<p>Do not claim an embed is offline content. It depends on the third-party service and the visitor network.</p>
<p><a href="https://developer.mozilla.org/en-US/docs/Web/HTML" target="_blank" rel="noopener noreferrer">HTML documentation</a></p>
